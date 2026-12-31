<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\BabelShipment;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

final class BabelShipmentService
{
    public function __construct(private readonly BabelClient $client) {}

    /** Reserve a durable unique attempt before the external write (never auto-retry). */
    public function create(Order $order, User $admin, array $input): BabelShipment
    {
        abort_unless($admin->isAdmin(), 403);

        if (! $this->client->configured()) {
            $this->refuse('ربط بابل غير مفعّل أو بيانات دخول المكتبة غير مكتملة.');
        }

        [$shipment, $payload] = DB::transaction(function () use ($order, $admin, $input): array {
            $order = Order::query()->lockForUpdate()->findOrFail($order->getKey());
            if ($order->status !== OrderStatus::Preparing) {
                $this->refuse('يمكن تسجيل الشحنة فقط لطلب قيد التجهيز.');
            }
            if (BabelShipment::query()->where('order_id', $order->id)->exists()) {
                $this->refuse('سبق تسجيل محاولة شحن لهذا الطلب. راجع مرجع الشحنة في لوحة بابل ولا تعاود إرسال الطلب.');
            }

            // Compare against fresh order data under the order row lock; do not
            // infer whether an existing amount uses old or new Syrian pounds.
            $paid = $order->payment_status === PaymentStatus::Paid;
            if (! $paid && $order->payment_method !== PaymentMethod::CashOnDelivery) {
                $this->refuse('طلب دفع غير نقدي ولم يثبت دفعه. أكّد الدفع أولاً في النظام.');
            }
            $amount = $paid ? '0.00' : (string) $order->total_price;
            $confirmed = number_format((float) $input['cod_amount'], 2, '.', '');
            if (number_format((float) $amount, 2, '.', '') !== $confirmed || (float) $amount < 0) {
                $this->refuse('مبلغ التحصيل المدخل لا يطابق المبلغ الحالي للطلب. راجع الطلب من جديد.');
            }
            if (! $paid && ! in_array($input['syp_denomination'] ?? null, ['old', 'new'], true)) {
                $this->refuse('حدّد ما إذا كان مبلغ الطلب بالليرة السورية القديمة أم الجديدة.');
            }
            $isNewSyp = $paid || $input['syp_denomination'] === 'new';

            // Use only the necessary recipient and destination fields from the
            // actual order. Never transmit payment references, item titles,
            // notes, unnecessary profile details or credentials to a carrier.
            $order->loadMissing('user');
            $recipient = $order->user;
            $name = trim((string) $recipient?->name);
            $address = trim((string) $order->address_text);
            $phone = $this->phone((string) $recipient?->phone);
            $lat = (float) $order->latitude;
            $lng = (float) $order->longitude;
            if ($name === '' || $address === '' || $phone === null || $order->latitude === null || $order->longitude === null
                || ! is_finite($lat) || ! is_finite($lng) || abs($lat) > 90 || abs($lng) > 180 || ($lat === 0.0 && $lng === 0.0)) {
                $this->refuse('بيانات المستعير أو عنوانه/موقعه ناقصة أو غير صالحة. تحقّق منها قبل الشحن.');
            }

            // Refuse missing or insufficient stock at registration time without
            // deducting/reserving it: fulfillment remains the existing manual
            // Sent transition, which validates and deducts the copies.
            $order->loadMissing('items.book');
            if ($order->items->isEmpty() || $order->items->contains(fn ($item) => $item->book === null || $item->book->quantity < $item->quantity)) {
                $this->refuse('تحقّق من توافر جميع الكتب قبل إنشاء شحنة.');
            }

            $reference = 'LIB-'.Str::ulid();
            $shipment = BabelShipment::create([
                'order_id' => $order->id,
                'submitted_by' => $admin->id,
                'reference' => $reference,
                'state' => BabelShipment::SUBMITTING,
                'weight_kg' => (int) $input['weight_kg'],
                'pickup_type' => $input['pickup_type'],
                'cod_amount' => $confirmed,
                'is_new_syp' => $isNewSyp,
            ]);

            return [$shipment, [
                'receiver' => [
                    'name' => mb_substr($name, 0, 150),
                    'phone' => $phone,
                    'address' => mb_substr($address, 0, 300),
                    'neighbourhood' => ['coordinates' => ['lat' => $lat, 'lng' => $lng]],
                ],
                'type' => 'box',
                'parts' => [['weight' => $shipment->weight_kg]],
                'contents' => 'كتب مكتبة',
                'reference' => $reference,
                'deliveryType' => 'address',
                'pickupType' => $shipment->pickup_type,
                'cod' => ['amount' => (float) $confirmed, 'currency' => 'SYP', 'isNewSYP' => $isNewSyp],
                'payer' => 'reseller',
            ]];
        });

        // A crash between reservation, HTTP or finalization leaves a durable
        // submitting attempt. Manual reconciliation is mandatory before any
        // different dispatch. No request/response body is persisted.
        try {
            $result = $this->client->createShipment($payload);
            $shipment->update([
                'state' => $result['state'],
                'awb' => $result['awb'],
                'http_status' => $result['status'],
                'carrier_status' => $result['state'] === BabelShipment::REGISTERED ? 'Created' : null,
            ]);
        } catch (Throwable) {
            // Keep the original durable reservation if storage fails as well.
            try {
                BabelShipment::query()->whereKey($shipment->id)->update([
                    'state' => BabelShipment::UNCERTAIN,
                    'awb' => null,
                    'carrier_status' => null,
                ]);
            } catch (Throwable) {
                $this->refuse('تعذّر تسجيل نتيجة بابل؛ قد تكون الشحنة أُنشئت. راجع بابل باستخدام مرجع المحاولة.');
            }
        }

        return $shipment->fresh();
    }

    public function track(Order $order, User $admin): BabelShipment
    {
        abort_unless($admin->isAdmin(), 403);
        if (! $this->client->configured()) {
            $this->refuse('ربط بابل غير مفعّل.');
        }
        $shipment = BabelShipment::query()->where('order_id', $order->id)->where('state', BabelShipment::REGISTERED)->first();
        if ($shipment === null || ! $shipment->awb) {
            $this->refuse('لا توجد بوليصة شحن مسجّلة لهذا الطلب.');
        }
        $status = $this->client->track($shipment->awb);
        if ($status === null) {
            $this->refuse('لم نستلم حالة تتبّع واضحة من بابل. لم تتغير حالة الطلب.');
        }
        $shipment->update(['carrier_status' => $status, 'tracking_checked_at' => now()]);

        return $shipment;
    }

    /** @return array{country: string, phone: string}|null */
    private function phone(string $raw): ?array
    {
        $phone = preg_replace('/[\s-]+/', '', trim($raw));
        if (preg_match('/\A(?:\+963|963|0)(9[0-9]{8})\z/', $phone, $match) !== 1) {
            return null;
        }

        return ['country' => '963', 'phone' => $match[1]];
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['babel' => $message]);
    }
}

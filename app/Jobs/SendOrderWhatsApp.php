<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Services\YaSendClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendOrderWhatsApp implements ShouldQueue
{
    use Queueable;

    // A timeout may have occurred after the provider accepted the message.
    // Never retry an uncertain send automatically.
    public int $tries = 1;

    public int $timeout = 45;

    public function __construct(public int $historyId, public string $consentFingerprint) {}

    public static function fingerprint(User $user): ?string
    {
        if ($user->role !== UserRole::Customer || ! $user->whatsapp_notifications_enabled ||
            ! $user->whatsapp_verified_at || ! preg_match('/^\+9639[0-9]{8}$/D', $user->phone)) {
            return null;
        }

        // Bind the queued event to this verified phone and consent generation,
        // without including a phone number or a message in the queue payload.
        return hash_hmac(
            'sha256',
            $user->getKey().'|'.$user->phone.'|'.$user->getRawOriginal('whatsapp_verified_at'),
            (string) config('app.key'),
        );
    }

    public function handle(YaSendClient $client): void
    {
        try {
            if (! $client->enabled()) {
                return;
            }

            $history = OrderStatusHistory::query()
                ->with('order.user')
                ->where('field', 'status')
                ->find($this->historyId);
            $order = $history?->order;
            $user = $order?->user;
            $status = $history ? OrderStatus::tryFrom($history->to_value) : null;

            if (! $history || ! $order || ! $user || ! $status ||
                $status === OrderStatus::tryFrom($history->from_value ?? '') ||
                ! $history->created_at || $history->created_at->lt(now()->subDay()) ||
                ! $this->matchesConsent($user, $history)) {
                return;
            }

            // The marker is committed before making a network request, even
            // if a duplicate job/replay or an ambiguous provider failure occurs.
            $claimed = DB::table('order_status_histories')
                ->where('id', $this->historyId)
                ->whereNull('whatsapp_attempted_at')
                ->update(['whatsapp_attempted_at' => now()]);

            if ($claimed !== 1) {
                return;
            }

            // Recheck consent, account and phone as close to actual delivery as
            // possible. Do not hold a database transaction across the network.
            $user = $order->user()->first();
            if (! $user || ! $this->matchesConsent($user, $history) || ! $client->enabled()) {
                return;
            }

            if (! $client->send($user->phone, $this->message($order->code, $status, $user->locale === 'en'))) {
                Log::warning('Order WhatsApp notification was not accepted.', ['history_id' => $this->historyId]);
            }
        } catch (Throwable $exception) {
            // No order-state rollback, no message body, phone, or provider
            // credentials in logs. Existing in-app and push channels are independent.
            Log::warning('Order WhatsApp notification failed.', [
                'history_id' => $this->historyId,
                'exception' => $exception::class,
            ]);
        }
    }

    private function matchesConsent(User $user, OrderStatusHistory $history): bool
    {
        $fingerprint = self::fingerprint($user);

        return $fingerprint !== null &&
            hash_equals($this->consentFingerprint, $fingerprint) &&
            $user->whatsapp_verified_at->lte($history->created_at);
    }

    private function message(string $code, OrderStatus $status, bool $english): string
    {
        return $english
            ? match ($status) {
                OrderStatus::Preparing => "Library: Your order {$code} has been confirmed.",
                OrderStatus::Sent => "Library: Your order {$code} has been sent.",
                OrderStatus::Received => "Library: Receipt of your order {$code} has been recorded.",
                OrderStatus::Cancelled => "Library: Your order {$code} has been cancelled.",
            }
        : match ($status) {
            OrderStatus::Preparing => "المكتبة: تم تأكيد طلبك رقم {$code}.",
            OrderStatus::Sent => "المكتبة: تم إرسال طلبك رقم {$code}.",
            OrderStatus::Received => "المكتبة: تم تأكيد استلام طلبك رقم {$code}.",
            OrderStatus::Cancelled => "المكتبة: تم إلغاء طلبك رقم {$code}.",
        };
    }
}

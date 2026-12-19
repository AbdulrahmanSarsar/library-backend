<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function place(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            $bookIds = collect($data['items'])->pluck('book_id')->all();
            $books = Book::whereIn('id', $bookIds)->get()->keyBy('id');

            $totalPrice = 0;
            $preparedItems = [];

            foreach ($data['items'] as $item) {
                /** @var Book $book */
                $book = $books[$item['book_id']];

                if ($book->quantity < $item['quantity']) {
                    throw new InsufficientStockException($book, (int) $item['quantity']);
                }

                $unitPrice = (float) $book->price;
                $totalPrice += $unitPrice * (int) $item['quantity'];

                $preparedItems[] = [
                    'book_id' => $book->id,
                    'quantity' => (int) $item['quantity'],
                    'unit_price' => $unitPrice,
                    'return_date' => $item['return_date'],
                ];
            }

            $method = PaymentMethod::from($data['payment_method']);
            $reference = match ($method) {
                PaymentMethod::Card => ($data['card_holder'] ?? '').' - ****'.($data['card_last4'] ?? ''),
                PaymentMethod::EWallet => $data['wallet_number'] ?? null,
                PaymentMethod::CashOnDelivery => null,
            };

            $order = Order::create([
                'user_id' => $user->id,
                'status' => OrderStatus::Preparing,
                'payment_status' => PaymentStatus::Unpaid,
                'payment_method' => $method,
                'payment_reference' => $reference,
                'total_price' => $totalPrice,
                'address_text' => $data['address_text'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'notes' => $data['notes'] ?? null,
            ]);

            $order->items()->createMany($preparedItems);

            $order->histories()->create([
                'changed_by' => $user->id,
                'field' => 'status',
                'from_value' => null,
                'to_value' => OrderStatus::Preparing->value,
                'created_at' => now(),
            ]);

            if (empty($user->address_text)) {
                $user->update([
                    'address_text' => $data['address_text'],
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                ]);
            }

            return $order->load(['items.book.author', 'items.book.category', 'histories']);
        });
    }

    public function changeStatus(Order $order, OrderStatus $to, User $by): Order
    {
        return DB::transaction(function () use ($order, $to, $by) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->getKey());
            $from = $order->status;
            $role = $by->role ?? UserRole::Customer;

            if (! $from->canTransitionTo($to, $role)) {
                throw new InvalidStatusTransitionException($from, $to);
            }

            if ($to === OrderStatus::Sent) {
                $this->deductStock($order);
                $order->sent_at = now();
            }

            if ($to === OrderStatus::Received) {
                $order->received_at = now();
            }

            $order->status = $to;
            $order->save();

            $order->histories()->create([
                'changed_by' => $by->id,
                'field' => 'status',
                'from_value' => $from->value,
                'to_value' => $to->value,
                'created_at' => now(),
            ]);

            return $order->fresh(['items.book.author', 'items.book.category', 'histories']);
        });
    }

    private function deductStock(Order $order): void
    {
        $order->loadMissing('items');
        $books = Book::whereIn('id', $order->items->pluck('book_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($order->items as $item) {
            $book = $books[$item->book_id];

            if ($book->quantity < $item->quantity) {
                throw new InsufficientStockException($book, $item->quantity);
            }

            $book->decrement('quantity', $item->quantity);
        }
    }
}

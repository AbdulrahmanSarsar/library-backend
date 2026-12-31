<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Events\OrderCancelled;
use App\Events\OrderPlaced;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidStatusTransitionException;
use App\Jobs\SendOrderWhatsApp;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Notifications\OrderStatusChangedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class OrderService
{
    public function place(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            // Serialize order creation against account deletion.
            $user = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $items = collect($data['items']);
            $bookIds = $items->pluck('book_id')->unique()->values()->all();

            $books = Book::query()
                ->whereIn('id', $bookIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $totalPrice = 0.0;
            $preparedItems = [];

            foreach ($items as $item) {
                $bookId = (int) $item['book_id'];
                $requestedQty = (int) $item['quantity'];

                /** @var Book|null $book */
                $book = $books->get($bookId);

                if (! $book) {
                    throw new RuntimeException("الكتاب المطلوب بالمعرف #{$bookId} غير موجود.");
                }

                if ($book->quantity < $requestedQty) {
                    throw new InsufficientStockException($book, $requestedQty);
                }

                $unitPrice = (float) $book->price;
                $totalPrice += $unitPrice * $requestedQty;

                $preparedItems[] = [
                    'book_id' => $book->id,
                    'quantity' => $requestedQty,
                    'unit_price' => $unitPrice,
                    'return_date' => $item['return_date'],
                ];
            }

            $method = PaymentMethod::from($data['payment_method']);

            $order = Order::create([
                'user_id' => $user->id,
                'status' => OrderStatus::Preparing,
                'payment_status' => PaymentStatus::Unpaid,
                'payment_method' => $method,
                'payment_reference' => $this->resolvePaymentReference($method, $data),
                'total_price' => $totalPrice,
                'address_text' => $data['address_text'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'notes' => $data['notes'] ?? null,
            ]);

            $order->items()->createMany($preparedItems);

            $history = $order->histories()->create([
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

            $this->queueWhatsApp($history, $user);

            DB::afterCommit(function () use ($order) {
                try {
                    OrderPlaced::dispatch($order);
                } catch (Throwable $e) {
                    report($e);
                }
            });

            return $order->load(['items.book.author', 'items.book.category', 'histories']);
        });
    }

    public function changeStatus(Order $order, OrderStatus $to, User $by): Order
    {
        return DB::transaction(function () use ($order, $to, $by) {
            /** @var Order $order */
            $order = Order::query()->lockForUpdate()->findOrFail($order->getKey());

            $from = $order->status;
            $role = $by->role ?? UserRole::Customer;

            if ($from === $to) {
                return $order->load(['items.book.author', 'items.book.category', 'histories']);
            }

            if (! $from->canTransitionTo($to, $role)) {
                throw new InvalidStatusTransitionException($from, $to);
            }

            if ($to === OrderStatus::Cancelled && $order->payment_status === PaymentStatus::Paid) {
                throw new InvalidStatusTransitionException($from, $to);
            }

            if ($to === OrderStatus::Sent && $from !== OrderStatus::Sent) {
                $this->deductStock($order);
                $order->sent_at = now();
            }
            if ($to === OrderStatus::Received && $from !== OrderStatus::Received) {
                $order->received_at = now();
            }

            $order->status = $to;
            $order->save();

            $history = $order->histories()->create([
                'changed_by' => $by->id,
                'field' => 'status',
                'from_value' => $from->value,
                'to_value' => $to->value,
                'created_at' => now(),
            ]);

            $this->queueWhatsApp($history);

            DB::afterCommit(function () use ($order, $to) {
                try {
                    if ($to === OrderStatus::Cancelled) {
                        OrderCancelled::dispatch($order);
                    } else {
                        $order->user->notify(new OrderStatusChangedNotification($order));
                    }
                } catch (Throwable $e) {
                    report($e);
                }
            });

            return $order->fresh(['items.book.author', 'items.book.category', 'histories']);
        });
    }

    public function changePaymentStatus(Order $order, PaymentStatus $to, User $by): Order
    {
        return DB::transaction(function () use ($order, $to, $by) {
            /** @var Order $order */
            $order = Order::query()->lockForUpdate()->findOrFail($order->getKey());

            $from = $order->payment_status;

            if ($from === $to) {
                return $order->load(['items.book.author', 'items.book.category', 'histories']);
            }

            if ($order->status === OrderStatus::Cancelled && $to === PaymentStatus::Paid) {
                throw new InvalidStatusTransitionException($order->status, $order->status);
            }
            $order->payment_status = $to;
            $order->paid_at = $to === PaymentStatus::Paid ? now() : null;
            $order->save();

            $order->histories()->create([
                'changed_by' => $by->id,
                'field' => 'payment_status',
                'from_value' => $from?->value,
                'to_value' => $to->value,
                'created_at' => now(),
            ]);

            return $order->fresh(['items.book.author', 'items.book.category', 'histories']);
        });
    }

    private function queueWhatsApp(OrderStatusHistory $history, ?User $user = null): void
    {
        try {
            if (! app(YaSendClient::class)->enabled()) {
                return;
            }
            $user ??= $history->order?->user;
            if (! $user) {
                return;
            }
            $fingerprint = SendOrderWhatsApp::fingerprint($user);
            if ($fingerprint === null) {
                return;
            }

            $historyId = $history->getKey();
            DB::afterCommit(function () use ($historyId, $fingerprint) {
                try {
                    // Never make an external WhatsApp send part of the
                    // HTTP transaction, even if the default queue is sync.
                    SendOrderWhatsApp::dispatch($historyId, $fingerprint)->onConnection('database');
                } catch (Throwable $exception) {
                    Log::warning('Could not queue order WhatsApp notification.', [
                        'history_id' => $historyId,
                        'exception' => $exception::class,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            Log::warning('Could not prepare order WhatsApp notification.', [
                'history_id' => $history->getKey(),
                'exception' => $exception::class,
            ]);
        }
    }

    private function deductStock(Order $order): void
    {
        $order->loadMissing('items');

        $bookIds = $order->items->pluck('book_id')->unique()->values()->all();

        $books = Book::query()
            ->whereIn('id', $bookIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($order->items as $item) {
            $bookId = (int) $item->book_id;
            $requestedQty = (int) $item->quantity;

            /** @var Book|null $book */
            $book = $books->get($bookId);

            if (! $book) {
                throw new RuntimeException(__('messages.stock_deduct_book_not_found', [
                    'id' => $bookId,
                ]));
            }

            if ($book->quantity < $requestedQty) {
                throw new InsufficientStockException($book, $requestedQty);
            }

            $book->decrement('quantity', $requestedQty);
        }
    }

    private function resolvePaymentReference(PaymentMethod $method, array $data): ?string
    {
        return match ($method) {// هي النسخة الاحدث من السويتش
            PaymentMethod::Card => ($data['card_holder'] ?? '').' - ****'.($data['card_last4'] ?? ''),
            PaymentMethod::EWallet => $data['wallet_number'] ?? null,
            PaymentMethod::CashOnDelivery => null,
        };
    }
}

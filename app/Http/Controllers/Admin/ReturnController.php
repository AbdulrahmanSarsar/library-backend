<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnController extends Controller
{
    public function update(Order $order, OrderItem $item)
    {
        DB::transaction(function () use ($order, $item) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $item = $order->items()->lockForUpdate()->findOrFail($item->id);
            if (! $item->isRental() || ! $item->return_date) {
                throw ValidationException::withMessages(['return' => __('messages.sale_cannot_be_returned')]);
            }
            if ($order->status !== OrderStatus::Received) {
                throw ValidationException::withMessages(['return' => __('messages.return_not_received')]);
            }
            if ($item->returned_at !== null) {
                return;
            }
            $book = Book::withTrashed()->lockForUpdate()->findOrFail($item->book_id);
            $book->increment('quantity', $item->quantity);
            $item->update(['returned_at' => now()]);
        });

        return back()->with('success', __('messages.return_recorded'));
    }
}

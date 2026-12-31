<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $locale = app()->getLocale();

        return [
            'id' => $this->id,
            'book' => $this->book ? (new BookResource($this->book))->withContext($locale)->resolve($request) : null,
            'quantity' => (int) $this->quantity,
            'unit_price' => (int) $this->unit_price,
            'transaction_type' => $this->transaction_type,
            'return_date' => $this->isRental() ? $this->return_date?->toDateString() : null,
            'returned_at' => $this->isRental() ? $this->returned_at?->toIso8601String() : null,
            'days_left' => $this->daysLeft(),
        ];
    }
}

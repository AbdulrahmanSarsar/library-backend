<?php

namespace App\Http\Resources;

use App\Http\Controllers\Api\V1\BookController;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $locale = app()->getLocale();

        return [
            'id' => $this->id,
            'book' => $this->book ? BookController::formatBook($this->book, $locale) : null,
            'quantity' => (int) $this->quantity,
            'unit_price' => (int) $this->unit_price,
            'return_date' => $this->return_date?->toDateString(),
            'returned_at' => $this->returned_at?->toIso8601String(),
            'days_left' => $this->daysLeft(),
        ];
    }
}

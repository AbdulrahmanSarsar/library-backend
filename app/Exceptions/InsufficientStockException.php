<?php

namespace App\Exceptions;

use App\Models\Book;
use Exception;
use Illuminate\Http\JsonResponse;

class InsufficientStockException extends Exception
{
    public function __construct(
        public readonly Book $book,
        public readonly int $requestedQuantity
    ) {
        $message = app()->getLocale() === 'en'
            ? "Available quantity for \"{$book->title}\" is only {$book->quantity}."
            : "الكمية المتوفرة من \"{$book->title}\" هي {$book->quantity} فقط.";

        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $this->getMessage(),
            'code' => 'insufficient_stock',
        ], 409);
    }
}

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
        $message = __('exceptions.insufficient_stock', [
            'title' => $book->title,
            'quantity' => $book->quantity,
            'requested' => $requestedQuantity,
        ]);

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

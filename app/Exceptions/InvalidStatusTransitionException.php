<?php

namespace App\Exceptions;

use App\Enums\OrderStatus;
use Exception;
use Illuminate\Http\JsonResponse;

class InvalidStatusTransitionException extends Exception
{
    public function __construct(
        public readonly OrderStatus $from,
        public readonly OrderStatus $to
    ) {
        $message = app()->getLocale() === 'en'
            ? "Cannot transition order status from {$from->value} to {$to->value}."
            : "لا يمكن تغيير حالة الطلب من {$from->label()} إلى {$to->label()}.";

        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $this->getMessage(),
            'code' => 'invalid_transition',
        ], 409);
    }
}

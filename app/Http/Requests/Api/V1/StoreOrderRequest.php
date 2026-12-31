<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxItems = config('library.max_items_per_order', 10);
        $maxCopies = config('library.max_copies_per_book', 3);

        return [
            'items' => ['required', 'array', 'min:1', "max:{$maxItems}"],
            'items.*.book_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('books', 'id')->whereNull('deleted_at'),
            ],
            'items.*.quantity' => ['required', 'integer', "between:1,{$maxCopies}"],
            // The locked book record determines whether a date is required or prohibited.
            'items.*.return_date' => ['nullable', 'date_format:Y-m-d'],
            'address_text' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'card_holder' => ['required_if:payment_method,card', 'nullable', 'string', 'max:80'],
            'card_last4' => ['required_if:payment_method,card', 'nullable', 'digits:4'],
            'wallet_number' => ['required_if:payment_method,e_wallet', 'nullable', 'regex:/^09\d{8}$/'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}

<?php

namespace App\Http\Requests\Api\v1;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

   protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $phone = preg_replace('/[^0-9+]/', '', (string) $this->input('phone'));

            if (str_starts_with($phone, '+963')) {
            } elseif (str_starts_with($phone, '963')) {
                $phone = '+' . $phone;
            } else {
                $phone = '+963' . ltrim($phone, '0');
            }

            $this->merge(['phone' => $phone]);
        }
    }

    public function rules(): array
    {
        return [
          'phone' => 'required|string',
            'password' => 'required|string',
        ];
    }
}

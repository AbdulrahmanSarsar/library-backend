<?php

namespace App\Http\Requests\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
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
        if (is_string($this->input('email'))) {
            $this->merge(['email' => User::normalizeEmail($this->input('email'))]);
        }

        if ($this->has('phone')) {
            $phone = preg_replace('/[^0-9+]/', '', (string) $this->input('phone'));

            if (str_starts_with($phone, '+963')) {
            } elseif (str_starts_with($phone, '963')) {
                $phone = '+'.$phone;
            } else {
                $phone = '+963'.ltrim($phone, '0');
            }

            $this->merge(['phone' => $phone]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => [
                'required',
                'string',
                'regex:/^(09[0-9]{8}|\+9639[0-9]{8})$/',
                'unique:users,phone',
            ],
            'email' => ['required', 'string', 'email:rfc', 'max:254', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:16', 'confirmed'],
            'locale' => ['sometimes', 'in:ar,en'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => __('messages.phone_regex'),
        ];
    }
}

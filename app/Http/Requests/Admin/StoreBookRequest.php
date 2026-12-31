<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Legacy clients can continue to submit the original Arabic field names.
        foreach (['title_ar' => 'title', 'description_ar' => 'description', 'author_name_ar' => 'author_name'] as $new => $old) {
            if (! $this->has($new) && $this->has($old)) {
                $this->merge([$new => $this->input($old)]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'title_ar' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'author_name_ar' => ['required', 'string', 'max:120'],
            'author_name_en' => ['nullable', 'string', 'max:120'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'transaction_type' => ['sometimes', 'required', 'in:rent,sale'],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'original_quantity' => [Rule::requiredIf($this->route('book') !== null), 'nullable', 'integer', 'min:0'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'description_ar' => ['required', 'string', 'max:10000'],
            'description_en' => ['nullable', 'string', 'max:10000'],
            'isbn' => ['nullable', 'string', 'max:20'],
            'publish_year' => ['nullable', 'integer', 'min:1901', 'max:'.min(2155, now()->year)],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}

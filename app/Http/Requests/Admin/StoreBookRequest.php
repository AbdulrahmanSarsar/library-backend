<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }


    public function rules(): array
    {
        return [

    'title' => ['required', 'string', 'max:200'],
            'author_name' => ['required', 'string', 'max:120'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id','required_without:category_name_ar'],
            'category_name_ar'=>['nullable','string','max:255','required_without:category_id'],
            'category_name_en'=>['nullable','string','max:255'],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'original_quantity' => ['required', 'integer', 'min:0'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'description' => ['required', 'string', 'max:10000'],
            'isbn' => ['nullable', 'string', 'max:20'],
            'publish_year' => ['nullable', 'integer', 'min:1901', 'max:'.now()->year],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
           
        ];       
    }
}
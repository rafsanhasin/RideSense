<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name'            => ['sometimes', 'required', 'string', 'max:150'],
            'category'        => ['sometimes', 'required', Rule::in(['helmet', 'jacket', 'gloves', 'boots', 'other'])],
            'description'     => ['nullable', 'string'],
            'price'           => ['nullable', 'numeric', 'min:0'],
            'stock_quantity'  => ['sometimes', 'required', 'integer', 'min:0'],
            'image_url'       => ['nullable', 'url', 'max:255'],
            'external_link'   => ['nullable', 'url', 'max:255'],
            'is_active'       => ['sometimes', 'boolean'],
        ];
    }
}

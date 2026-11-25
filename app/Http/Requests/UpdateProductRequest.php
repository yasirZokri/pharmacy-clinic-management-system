<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('products', 'name')->ignore($this->route('product'))],
            'units_per_pack' => ['required', 'integer', 'min:1'],
            'units_per_strip' => ['nullable', 'integer', 'min:1', 'required_with:strip_price'],
            'pack_price' => ['nullable', 'numeric', 'min:0', 'required_without_all:unit_price,strip_price'],
            'strip_price' => ['nullable', 'numeric', 'min:0', 'required_without_all:unit_price,pack_price'],
            'unit_price' => ['nullable', 'numeric', 'min:0', 'required_without_all:pack_price,strip_price'],
            'reorder_level' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'pack_price.required_without_all' => 'At least one price is required.',
            'strip_price.required_without_all' => 'At least one price is required.',
            'unit_price.required_without_all' => 'At least one price is required.',
        ];
    }
}

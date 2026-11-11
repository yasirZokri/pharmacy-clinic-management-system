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
            'pack_price' => ['nullable', 'numeric', 'min:0', 'required_without:unit_price'],
            'unit_price' => ['nullable', 'numeric', 'min:0', 'required_without:pack_price'],
            'reorder_level' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'pack_price.required_without' => 'At least one of pack price or unit price is required.',
            'unit_price.required_without' => 'At least one of pack price or unit price is required.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'items.*.mode' => ['required', Rule::in(['unit', 'strip', 'pack'])],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'payment_status' => ['nullable', Rule::in(['paid', 'credit'])],
            'patient_id' => [
                'nullable',
                Rule::requiredIf(fn () => $this->input('payment_status') === 'credit'),
                'integer',
                Rule::exists('patients', 'id')->whereNull('deleted_at'),
            ],
            'paid_now' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'The cart is empty.',
            'items.min' => 'The cart is empty.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Enums\TrustTransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTrustTransactionRequest extends FormRequest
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
            'type' => ['required', Rule::enum(TrustTransactionType::class)],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'transacted_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.min' => 'Amount must be greater than zero.',
        ];
    }
}

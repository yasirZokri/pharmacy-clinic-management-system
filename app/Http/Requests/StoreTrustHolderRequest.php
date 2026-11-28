<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTrustHolderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $initialDeposit = $this->input('initial_deposit');

        if (is_numeric($initialDeposit) && (float) $initialDeposit === 0.0) {
            $this->merge(['initial_deposit' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'initial_deposit' => ['nullable', 'numeric', 'min:0.01'],
            'phone' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

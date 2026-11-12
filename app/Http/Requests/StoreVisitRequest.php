<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVisitRequest extends FormRequest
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
            'patient_id' => [
                'nullable',
                'required_without:patient_name',
                'integer',
                Rule::exists('patients', 'id')->whereNull('deleted_at'),
            ],
            'patient_name' => ['nullable', 'required_without:patient_id', 'string', 'max:255'],
            'patient_phone' => ['nullable', 'string', 'max:30'],
            'patient_age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'complaint' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'patient_id.required_without' => 'Choose an existing patient or enter a name for a new one.',
            'patient_name.required_without' => 'Choose an existing patient or enter a name for a new one.',
        ];
    }
}

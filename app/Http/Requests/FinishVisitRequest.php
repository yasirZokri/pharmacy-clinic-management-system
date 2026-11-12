<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FinishVisitRequest extends FormRequest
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
            'prescription_text' => ['required', 'string', 'max:10000'],
        ];
    }
}

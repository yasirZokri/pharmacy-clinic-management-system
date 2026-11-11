<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReceiveBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'packs' => ['required', 'integer', 'min:1'],
            'expiry_month' => ['required', 'date_format:Y-m'],
            'received_at' => ['required', 'date_format:Y-m-d'],
        ];
    }
}

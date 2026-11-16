<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'payment_status' => ['nullable', Rule::in(['paid', 'credit'])],
            'consultation_fee' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'paid_now' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('payment_status') !== 'credit') {
                    return;
                }

                $fee = round((float) $this->input('consultation_fee', 0), 2);
                $paid = round((float) $this->input('paid_now', 0), 2);

                if ($fee > 0 && $paid >= $fee) {
                    $validator->errors()->add(
                        'paid_now',
                        'Paid now must be less than the consultation fee when paying on credit.',
                    );
                }
            },
        ];
    }
}

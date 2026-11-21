<?php

namespace App\Http\Requests;

use App\Enums\StockMovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WriteOffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['damaged', 'expired', 'other'])],
            'all' => ['sometimes', 'boolean'],
            'quantity' => [Rule::requiredIf(! $this->boolean('all')), 'nullable', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function movementType(): StockMovementType
    {
        return $this->string('type')->toString() === 'expired'
            ? StockMovementType::Expired
            : StockMovementType::Damaged;
    }

    public function movementNote(): ?string
    {
        $note = trim($this->string('note')->toString());

        if ($note !== '') {
            return $note;
        }

        return $this->string('type')->toString() === 'other' ? 'Other' : null;
    }
}

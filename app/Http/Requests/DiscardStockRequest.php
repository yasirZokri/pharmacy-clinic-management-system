<?php

namespace App\Http\Requests;

use App\Enums\StockMovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DiscardStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', Rule::in(['expired', 'damaged', 'other'])],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function movementType(): StockMovementType
    {
        return $this->string('reason')->toString() === 'expired'
            ? StockMovementType::Expired
            : StockMovementType::Damaged;
    }

    public function movementNote(): ?string
    {
        $note = trim($this->string('note')->toString());

        if ($note !== '') {
            return $note;
        }

        return $this->string('reason')->toString() === 'other' ? 'Other' : null;
    }
}

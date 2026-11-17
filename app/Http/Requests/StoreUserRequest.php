<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', $this->emailRule()],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::enum(UserRole::class)],
        ];
    }

    private function emailRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $existing = User::withTrashed()->where('email', $value)->first();

            if ($existing?->trashed()) {
                $fail('This email was used by a deleted user.');
            } elseif ($existing) {
                $fail('This email is already in use.');
            }
        };
    }
}

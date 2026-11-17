<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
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
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', $this->emailRule($user instanceof User ? $user : null)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];
    }

    private function emailRule(?User $ignore = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($ignore): void {
            $query = User::withTrashed()->where('email', $value);

            if ($ignore !== null) {
                $query->whereKeyNot($ignore->getKey());
            }

            $existing = $query->first();

            if ($existing?->trashed()) {
                $fail('This email was used by a deleted user.');
            } elseif ($existing) {
                $fail('This email is already in use.');
            }
        };
    }
}

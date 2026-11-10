<?php

namespace Database\Factories;

use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DebtPayment>
 */
class DebtPaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'debt_id' => Debt::factory(),
            'user_id' => User::factory(),
            'amount' => fake()->randomFloat(2, 1, 100),
            'paid_at' => now(),
            'note' => null,
        ];
    }
}

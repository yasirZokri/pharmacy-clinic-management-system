<?php

namespace Database\Factories;

use App\Models\Patient;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    public function definition(): array
    {
        $total = fake()->randomFloat(2, 1, 500);

        return [
            'patient_id' => Patient::factory(),
            'visit_id' => null,
            'user_id' => User::factory(),
            'total_amount' => $total,
            'paid_amount' => $total,
            'sold_at' => now(),
            'note' => null,
        ];
    }
}

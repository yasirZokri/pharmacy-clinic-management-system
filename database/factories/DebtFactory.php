<?php

namespace Database\Factories;

use App\Enums\DebtSource;
use App\Enums\DebtStatus;
use App\Models\Debt;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Debt>
 */
class DebtFactory extends Factory
{
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'sale_id' => null,
            'visit_id' => null,
            'source' => DebtSource::Sale,
            'amount' => fake()->randomFloat(2, 1, 500),
            'paid_amount' => 0,
            'status' => DebtStatus::Unpaid,
            'paid_at' => null,
        ];
    }
}

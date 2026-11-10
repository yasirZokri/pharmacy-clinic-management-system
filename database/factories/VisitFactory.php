<?php

namespace Database\Factories;

use App\Enums\VisitStatus;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Visit>
 */
class VisitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'doctor_id' => User::factory(),
            'visit_date' => fake()->dateTimeBetween('-1 month', 'now')->format('Y-m-d'),
            'status' => VisitStatus::InProgress,
            'complaint' => fake()->sentence(),
            'diagnosis' => null,
            'prescription_text' => null,
        ];
    }
}

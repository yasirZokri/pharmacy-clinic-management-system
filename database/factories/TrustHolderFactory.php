<?php

namespace Database\Factories;

use App\Models\TrustHolder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrustHolder>
 */
class TrustHolderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'note' => null,
        ];
    }
}

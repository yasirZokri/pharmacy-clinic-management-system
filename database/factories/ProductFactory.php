<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'units_per_pack' => fake()->numberBetween(10, 100),
            'pack_price' => fake()->randomFloat(2, 5, 500),
            'unit_price' => fake()->randomFloat(2, 0.25, 5),
            'reorder_level' => fake()->numberBetween(10, 50),
            'is_active' => true,
        ];
    }
}

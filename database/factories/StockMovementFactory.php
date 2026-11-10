<?php

namespace Database\Factories;

use App\Enums\StockMovementType;
use App\Models\Batch;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'batch_id' => Batch::factory(),
            'user_id' => User::factory(),
            'sale_item_id' => null,
            'type' => StockMovementType::Received,
            'quantity' => fake()->numberBetween(1, 100),
            'note' => null,
        ];
    }
}

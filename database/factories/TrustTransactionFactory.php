<?php

namespace Database\Factories;

use App\Enums\TrustTransactionType;
use App\Models\TrustHolder;
use App\Models\TrustTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrustTransaction>
 */
class TrustTransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'trust_holder_id' => TrustHolder::factory(),
            'type' => TrustTransactionType::Deposit,
            'amount' => fake()->randomFloat(2, 1, 100),
            'transacted_at' => today()->toDateString(),
            'note' => null,
        ];
    }
}

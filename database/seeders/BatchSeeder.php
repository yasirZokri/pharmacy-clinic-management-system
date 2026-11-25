<?php

namespace Database\Seeders;

use App\Actions\ReceiveStock;
use App\Actions\WriteOffStock;
use App\Enums\StockMovementType;
use App\Models\Product;
use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Seeder;

class BatchSeeder extends Seeder
{
    use SeedsDemoData;

    public function run(): void
    {
        $userId = $this->userId();

        foreach (Product::query()->orderBy('id')->get() as $index => $product) {
            $batchCount = $index % 8 === 0
                ? 3
                : ($index % 5 === 0 ? 1 : ($index % 9 === 0 ? 2 : 1 + ($index % 3)));

            for ($batchIndex = 0; $batchIndex < $batchCount; $batchIndex++) {
                $batch = (new ReceiveStock)->execute(
                    $product->id,
                    $this->packsFor($index, $batchIndex),
                    $this->expiryFor($index, $batchIndex),
                    now()->subDays(fake()->numberBetween(20, 80))->toDateString(),
                    $userId,
                );

                if ($index % 8 === 0 && $batchIndex === 0) {
                    $keep = max(1, intdiv((int) $product->units_per_pack, 4));
                    $quantity = $batch->quantity_remaining - $keep;

                    if ($quantity > 0) {
                        (new WriteOffStock)->execute(
                            $batch->id,
                            $quantity,
                            StockMovementType::Damaged,
                            $userId,
                            'Damaged stock removed',
                        );
                    }
                }
            }
        }
    }

    private function packsFor(int $index, int $batchIndex): int
    {
        if ($index % 8 === 0 && $batchIndex === 0) {
            return 6;
        }

        if ($index % 5 === 0) {
            return 1;
        }

        return fake()->numberBetween(2, 5) + $batchIndex;
    }

    private function expiryFor(int $index, int $batchIndex): string
    {
        if ($batchIndex === 0 && $index % 9 === 0) {
            return today()->subDays(15)->toDateString();
        }

        if ($batchIndex === 0 && $index % 7 === 0) {
            return today()->addDays(10)->toDateString();
        }

        return today()->addMonths(6 + ($index + $batchIndex) % 12)->toDateString();
    }
}

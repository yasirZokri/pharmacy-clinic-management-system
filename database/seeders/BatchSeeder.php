<?php

namespace Database\Seeders;

use App\Models\Product;
use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BatchSeeder extends Seeder
{
    use SeedsDemoData;

    public function run(): void
    {
        $userId = $this->userId();
        $movements = [];
        $records = [];

        $products = Product::query()->orderBy('id')->get();

        foreach ($products as $index => $product) {
            foreach ($this->specsFor($index, $product) as $spec) {
                $batchId = DB::table('batches')->insertGetId([
                    'product_id' => $product->id,
                    'expiry_date' => $spec['expiry']->toDateString(),
                    'quantity_received' => $spec['quantity'],
                    'quantity_remaining' => $spec['quantity'],
                    'received_at' => $spec['received']->toDateString(),
                    'created_at' => $spec['received'],
                    'updated_at' => $spec['received'],
                ]);

                $movements[] = [
                    'product_id' => $product->id,
                    'batch_id' => $batchId,
                    'user_id' => $userId,
                    'sale_item_id' => null,
                    'type' => 'received',
                    'quantity' => $spec['quantity'],
                    'note' => null,
                    'created_at' => $spec['received'],
                    'updated_at' => $spec['received'],
                ];

                $records[] = [
                    'id' => $batchId,
                    'product_id' => $product->id,
                    'remaining' => $spec['quantity'],
                    'received_at' => $spec['received'],
                    'expiry' => $spec['expiry'],
                ];
            }
        }

        $this->applyWriteOffs($records, $movements, $userId);

        $this->insertRows('stock_movements', $movements);
    }

    private function specsFor(int $index, Product $product): array
    {
        if ($index % 13 === 0) {
            return [$this->expiredSpec(), $this->expiredSpec()];
        }

        if ($index % 11 === 0) {
            return [$this->healthySpec(max(1, intdiv($product->reorder_level, 2)))];
        }

        $specs = [
            $this->healthySpec(fake()->numberBetween(120, 400)),
            $this->healthySpec(fake()->numberBetween(80, 250)),
        ];

        if ($index % 5 === 0) {
            $specs[] = $this->nearExpirySpec();
        } elseif ($index % 7 === 0) {
            $specs[] = $this->expiredSpec();
        } else {
            $specs[] = $this->healthySpec(fake()->numberBetween(60, 200));
        }

        return $specs;
    }

    private function healthySpec(int $quantity): array
    {
        return [
            'expiry' => today()->addMonths(fake()->numberBetween(6, 24))->endOfMonth(),
            'received' => $this->recentReceivedAt(),
            'quantity' => $quantity,
        ];
    }

    private function nearExpirySpec(): array
    {
        return [
            'expiry' => today()->addDays(fake()->numberBetween(5, 80)),
            'received' => $this->recentReceivedAt(),
            'quantity' => fake()->numberBetween(40, 150),
        ];
    }

    private function expiredSpec(): array
    {
        $expiry = today()->subDays(fake()->numberBetween(10, 60));

        return [
            'expiry' => $expiry,
            'received' => now()->subDays(fake()->numberBetween(75, 90))
                ->setTime(fake()->numberBetween(9, 16), fake()->numberBetween(0, 59)),
            'quantity' => fake()->numberBetween(40, 120),
        ];
    }

    private function recentReceivedAt(): Carbon
    {
        return now()->subDays(fake()->numberBetween(15, 90))
            ->setTime(fake()->numberBetween(9, 16), fake()->numberBetween(0, 59));
    }

    private function applyWriteOffs(array &$records, array &$movements, int $userId): void
    {
        $healthy = array_values(array_filter(
            $records,
            fn (array $record) => $record['remaining'] > 0 && $record['expiry']->gte(today()),
        ));

        $expired = array_values(array_filter(
            $records,
            fn (array $record) => $record['remaining'] > 0 && $record['expiry']->lt(today()),
        ));

        foreach (array_slice($healthy, 0, 4) as $record) {
            $this->writeOff($records, $record['id'], $record['remaining'], 'damaged', $userId, $movements);
        }

        foreach (array_slice($expired, 0, 3) as $record) {
            $this->writeOff(
                $records,
                $record['id'],
                max(1, intdiv($record['remaining'], 2)),
                'expired',
                $userId,
                $movements,
            );
        }

        foreach (array_slice($healthy, 4, 3) as $record) {
            $this->writeOff(
                $records,
                $record['id'],
                max(1, intdiv($record['remaining'], 3)),
                'damaged',
                $userId,
                $movements,
            );
        }
    }

    private function writeOff(
        array &$records,
        int $batchId,
        int $quantity,
        string $type,
        int $userId,
        array &$movements,
    ): void {
        foreach ($records as &$record) {
            if ($record['id'] !== $batchId) {
                continue;
            }

            $quantity = min($quantity, $record['remaining']);

            if ($quantity <= 0) {
                return;
            }

            $date = now()->subDays(fake()->numberBetween(1, 30))
                ->setTime(fake()->numberBetween(9, 17), fake()->numberBetween(0, 59));

            if ($date->lt($record['received_at'])) {
                $date = $record['received_at']->copy()->addHours(2);
            }

            if ($date->gt(now())) {
                $date = now()->subHour();
            }

            $record['remaining'] -= $quantity;

            DB::table('batches')->where('id', $batchId)->update([
                'quantity_remaining' => $record['remaining'],
            ]);

            $movements[] = [
                'product_id' => $record['product_id'],
                'batch_id' => $batchId,
                'user_id' => $userId,
                'sale_item_id' => null,
                'type' => $type,
                'quantity' => -$quantity,
                'note' => $type === 'expired' ? 'Expired stock removed' : 'Damaged stock removed',
                'created_at' => $date,
                'updated_at' => $date,
            ];

            return;
        }
    }
}

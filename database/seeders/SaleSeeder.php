<?php

namespace Database\Seeders;

use App\Enums\VisitStatus;
use App\Models\Patient;
use App\Models\Product;
use App\Models\Visit;
use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SaleSeeder extends Seeder
{
    use SeedsDemoData;

    public function run(): void
    {
        $userId = $this->userId();
        $patientIds = Patient::query()->pluck('id')->all();

        $visitsByPatient = Visit::query()
            ->where('status', VisitStatus::Finished->value)
            ->get()
            ->groupBy('patient_id');

        $products = Product::query()
            ->with(['batches' => fn ($query) => $query->where('quantity_remaining', '>', 0)
                ->orderBy('expiry_date')
                ->orderBy('id')])
            ->get()
            ->filter(fn (Product $product) => $this->unitPrice($product) !== null && $product->batches->isNotEmpty())
            ->values();

        $batchState = [];
        $productBatches = [];

        foreach ($products as $product) {
            foreach ($product->batches as $batch) {
                $batchState[$batch->id] = [
                    'product_id' => $product->id,
                    'expiry' => $batch->expiry_date->copy(),
                    'received' => $batch->received_at->copy(),
                    'remaining' => (int) $batch->quantity_remaining,
                ];

                $productBatches[$product->id][] = $batch->id;
            }
        }

        $movements = [];
        $debtRows = [];
        $dirtyBatches = [];
        $saleCount = 0;

        $end = now()->subHours(2);
        $start = $end->copy()->subDays(75);

        for ($index = 0; $index < 100; $index++) {
            $soldAt = $start->copy()->addDays((int) floor($index * 75 / 99));
            $soldAt->setTime(fake()->numberBetween(8, 19), fake()->numberBetween(0, 59));

            if ($soldAt->gt($end)) {
                $soldAt = $end->copy();
            }

            $candidates = $products->filter(function (Product $product) use ($productBatches, $batchState, $soldAt) {
                foreach ($productBatches[$product->id] ?? [] as $batchId) {
                    if ($this->available($batchState[$batchId], $soldAt)) {
                        return true;
                    }
                }

                return false;
            })->values();

            if ($candidates->isEmpty()) {
                continue;
            }

            $itemTarget = min(2 + ($index % 2), $candidates->count());
            $picked = fake()->randomElements($candidates->all(), $itemTarget);

            $items = [];

            foreach ($picked as $product) {
                $unitPrice = $this->unitPrice($product);
                $available = 0;

                foreach ($productBatches[$product->id] as $batchId) {
                    $batch = $batchState[$batchId];

                    if ($this->available($batch, $soldAt)) {
                        $available += $batch['remaining'];
                    }
                }

                if ($available < 1) {
                    continue;
                }

                $quantity = fake()->numberBetween(1, min(12, $available));
                $remaining = $quantity;
                $lines = [];

                foreach ($productBatches[$product->id] as $batchId) {
                    if ($remaining === 0) {
                        break;
                    }

                    $batch = &$batchState[$batchId];

                    if (! $this->available($batch, $soldAt)) {
                        continue;
                    }

                    $take = min($remaining, $batch['remaining']);
                    $batch['remaining'] -= $take;
                    $remaining -= $take;
                    $dirtyBatches[$batchId] = true;

                    $lines[] = [
                        'batch_id' => $batchId,
                        'quantity' => $take,
                        'unit_price' => $unitPrice,
                        'line_total' => round($take * $unitPrice, 2),
                    ];
                }

                unset($batch);

                if ($lines !== []) {
                    $items[] = ['product_id' => $product->id, 'lines' => $lines];
                }
            }

            if ($items === []) {
                continue;
            }

            $total = 0.0;

            foreach ($items as $item) {
                foreach ($item['lines'] as $line) {
                    $total += $line['line_total'];
                }
            }

            $total = round($total, 2);
            $isDebt = $index % 3 === 0;
            $patientId = null;
            $visitId = null;

            if ($isDebt) {
                if ($patientIds === []) {
                    throw new \RuntimeException('Cannot create demo debts without patients.');
                }

                $patientId = fake()->randomElement($patientIds);
                $visitId = $this->visitFor($visitsByPatient, $patientId, $soldAt);
                $paid = round($total * fake()->randomFloat(2, 0.25, 0.7), 2);
                $paid = max(0.01, min($paid, round($total - 0.01, 2)));
            } else {
                $paid = $total;

                if ($index % 4 !== 0 && $patientIds !== []) {
                    $patientId = fake()->randomElement($patientIds);
                    $visitId = $this->visitFor($visitsByPatient, $patientId, $soldAt);
                }
            }

            $saleId = DB::table('sales')->insertGetId([
                'patient_id' => $patientId,
                'visit_id' => $visitId,
                'user_id' => $userId,
                'total_amount' => $total,
                'paid_amount' => $paid,
                'sold_at' => $soldAt,
                'note' => null,
                'created_at' => $soldAt,
                'updated_at' => $soldAt,
            ]);

            foreach ($items as $item) {
                foreach ($item['lines'] as $line) {
                    $saleItemId = DB::table('sale_items')->insertGetId([
                        'sale_id' => $saleId,
                        'product_id' => $item['product_id'],
                        'batch_id' => $line['batch_id'],
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unit_price'],
                        'line_total' => $line['line_total'],
                        'created_at' => $soldAt,
                        'updated_at' => $soldAt,
                    ]);

                    $movements[] = [
                        'product_id' => $item['product_id'],
                        'batch_id' => $line['batch_id'],
                        'user_id' => $userId,
                        'sale_item_id' => $saleItemId,
                        'type' => 'dispensed',
                        'quantity' => -$line['quantity'],
                        'note' => null,
                        'created_at' => $soldAt,
                        'updated_at' => $soldAt,
                    ];
                }
            }

            if ($isDebt) {
                $debtRows[] = [
                    'patient_id' => $patientId,
                    'sale_id' => $saleId,
                    'amount' => round($total - $paid, 2),
                    'paid_amount' => 0,
                    'status' => 'unpaid',
                    'paid_at' => null,
                    'created_at' => $soldAt,
                    'updated_at' => $soldAt,
                ];
            }

            $saleCount++;
        }

        if ($saleCount < 100) {
            throw new \RuntimeException("Only {$saleCount} demo sales could be generated.");
        }

        foreach (array_keys($dirtyBatches) as $batchId) {
            DB::table('batches')->where('id', $batchId)->update([
                'quantity_remaining' => $batchState[$batchId]['remaining'],
                'updated_at' => now(),
            ]);
        }

        $this->insertRows('stock_movements', $movements);
        $this->insertRows('debts', $debtRows);
    }

    private function available(array $batch, Carbon $soldAt): bool
    {
        return $batch['remaining'] > 0
            && $batch['received']->lte($soldAt)
            && $batch['expiry']->copy()->endOfDay()->gte($soldAt);
    }

    private function visitFor($visitsByPatient, int $patientId, Carbon $soldAt): ?int
    {
        $visits = $visitsByPatient->get($patientId);

        if (! $visits || ! fake()->boolean(40)) {
            return null;
        }

        $visit = $visits->first(
            fn (Visit $visit) => $visit->visit_date->lte($soldAt->copy()->endOfDay()),
        );

        return $visit?->id;
    }

    private function unitPrice(Product $product): ?float
    {
        if ($product->unit_price !== null) {
            return round((float) $product->unit_price, 2);
        }

        if ($product->pack_price !== null && $product->units_per_pack > 0) {
            return round((float) $product->pack_price / $product->units_per_pack, 2);
        }

        return null;
    }
}

<?php

namespace Database\Seeders;

use App\Actions\DispenseSale;
use App\Enums\UnitType;
use App\Models\Patient;
use App\Models\Product;
use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Seeder;

class SaleSeeder extends Seeder
{
    use SeedsDemoData;

    public function run(): void
    {
        $products = Product::query()->orderBy('id')->get();
        $patientIds = Patient::query()->whereNull('deleted_at')->orderBy('id')->pluck('id')->all();

        $specs = [
            ['lines' => [[0, 'unit', 3]], 'credit' => false],
            ['lines' => [[0, 'strip', 1]], 'credit' => false],
            ['lines' => [[1, 'pack', 1]], 'credit' => false],
            ['lines' => [[3, 'unit', 2], [4, 'pack', 1]], 'credit' => true],
            ['lines' => [[6, 'strip', 1], [6, 'unit', 2]], 'credit' => true],
            ['lines' => [[9, 'pack', 1]], 'credit' => false],
        ];

        foreach ($specs as $index => $spec) {
            $items = [];
            $total = 0.0;

            foreach ($spec['lines'] as [$productIndex, $mode, $quantity]) {
                $product = $products[$productIndex];
                $type = UnitType::from($mode);
                $price = (float) $product->priceFor($type);

                $items[] = [
                    'product_id' => $product->id,
                    'unit_type' => $type->value,
                    'quantity' => $quantity,
                ];

                $total = round($total + $quantity * $price, 2);
            }

            $patientId = $spec['credit'] ? $patientIds[$index % count($patientIds)] : null;

            (new DispenseSale)->execute(
                $this->userId(),
                $patientId,
                null,
                $items,
                $spec['credit'] ? round($total * 0.5, 2) : $total,
            );
        }
    }
}

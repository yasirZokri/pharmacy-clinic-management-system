<?php

namespace App\Actions;

use App\Enums\DebtSource;
use App\Enums\DebtStatus;
use App\Enums\StockMovementType;
use App\Enums\UnitType;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidPaymentException;
use App\Exceptions\InvalidStockQuantityException;
use App\Exceptions\MissingProductPriceException;
use App\Exceptions\PatientRequiredException;
use App\Models\Batch;
use App\Models\Debt;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DispenseSale
{
    public function execute(
        int $userId,
        ?int $patientId,
        ?int $visitId,
        array $items,
        float $paidAmount,
        ?string $note = null,
    ): Sale {
        return DB::transaction(function () use ($userId, $patientId, $visitId, $items, $paidAmount, $note) {
            $sale = Sale::create([
                'patient_id' => $patientId,
                'visit_id' => $visitId,
                'user_id' => $userId,
                'total_amount' => 0,
                'paid_amount' => 0,
                'sold_at' => now(),
                'note' => $note,
            ]);

            $total = 0.0;

            foreach ($items as $item) {
                $quantity = (int) $item['quantity'];

                if ($quantity < 1) {
                    throw new InvalidStockQuantityException('Sale quantity must be greater than zero.');
                }

                $product = Product::query()->findOrFail($item['product_id']);
                $type = UnitType::tryFrom($item['unit_type'] ?? $item['mode'] ?? 'unit') ?? UnitType::Unit;
                $price = $product->priceFor($type);

                if ($price === null) {
                    throw new MissingProductPriceException("Product {$product->name} has no price for {$type->value} sales.");
                }

                $unitsPer = $product->unitsIn($type);

                if ($unitsPer < 1) {
                    throw new MissingProductPriceException("Product {$product->name} has no price for {$type->value} sales.");
                }

                $remaining = $quantity * $unitsPer;

                $batches = Batch::query()
                    ->where('product_id', $product->id)
                    ->where('expiry_date', '>=', Carbon::today()->toDateString())
                    ->where('quantity_remaining', '>', 0)
                    ->orderBy('expiry_date')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($batches as $batch) {
                    if ($remaining === 0) {
                        break;
                    }

                    $take = intdiv(min($remaining, $batch->quantity_remaining), $unitsPer) * $unitsPer;

                    if ($take === 0) {
                        continue;
                    }

                    $soldQuantity = intdiv($take, $unitsPer);
                    $lineTotal = round($soldQuantity * $price, 2);

                    $saleItem = SaleItem::create([
                        'sale_id' => $sale->id,
                        'product_id' => $product->id,
                        'batch_id' => $batch->id,
                        'unit_type' => $type->value,
                        'quantity' => $soldQuantity,
                        'unit_price' => $price,
                        'line_total' => $lineTotal,
                    ]);

                    $batch->quantity_remaining -= $take;
                    $batch->save();

                    StockMovement::create([
                        'product_id' => $product->id,
                        'batch_id' => $batch->id,
                        'user_id' => $userId,
                        'sale_item_id' => $saleItem->id,
                        'type' => StockMovementType::Dispensed,
                        'quantity' => -$take,
                    ]);

                    $total = round($total + $lineTotal, 2);
                    $remaining -= $take;
                }

                if ($remaining > 0) {
                    throw new InsufficientStockException("Not enough stock for product {$product->name}.");
                }
            }

            $paid = round($paidAmount, 2);

            if ($paid > $total || $paid < 0) {
                throw new InvalidPaymentException('Paid amount cannot exceed the sale total.');
            }

            $sale->update([
                'total_amount' => $total,
                'paid_amount' => $paid,
            ]);

            if ($total > $paid) {
                if ($patientId === null) {
                    throw new PatientRequiredException('A patient is required when the sale is not fully paid.');
                }

                Debt::create([
                    'patient_id' => $patientId,
                    'sale_id' => $sale->id,
                    'source' => DebtSource::Sale,
                    'amount' => round($total - $paid, 2),
                    'paid_amount' => 0,
                    'status' => DebtStatus::Unpaid,
                ]);
            }

            return $sale;
        });
    }
}

<?php

namespace App\Actions;

use App\Enums\DebtSource;
use App\Enums\DebtStatus;
use App\Enums\StockMovementType;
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
                $unitPrice = $this->unitPrice($product);
                $remaining = $quantity;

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

                    $take = min($remaining, $batch->quantity_remaining);

                    $saleItem = SaleItem::create([
                        'sale_id' => $sale->id,
                        'product_id' => $product->id,
                        'batch_id' => $batch->id,
                        'quantity' => $take,
                        'unit_price' => $unitPrice,
                        'line_total' => round($take * $unitPrice, 2),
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

                    $remaining -= $take;
                }

                if ($remaining > 0) {
                    throw new InsufficientStockException("Not enough stock for product {$product->name}.");
                }

                $total = round($total + $quantity * $unitPrice, 2);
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

    private function unitPrice(Product $product): float
    {
        if ($product->unit_price !== null) {
            return round((float) $product->unit_price, 2);
        }

        if ($product->pack_price !== null && $product->units_per_pack > 0) {
            return round((float) $product->pack_price / $product->units_per_pack, 2);
        }

        throw new MissingProductPriceException("Product {$product->name} has no price.");
    }
}

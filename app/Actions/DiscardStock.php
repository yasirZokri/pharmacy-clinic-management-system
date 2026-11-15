<?php

namespace App\Actions;

use App\Enums\StockMovementType;
use App\Models\Batch;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DiscardStock
{
    public function __construct(private WriteOffStock $writeOffStock) {}

    public function forProduct(
        Product $product,
        StockMovementType $type,
        int $userId,
        ?string $note = null,
    ): int {
        return DB::transaction(function () use ($product, $type, $userId, $note) {
            $batches = Batch::query()
                ->where('product_id', $product->id)
                ->where('quantity_remaining', '>', 0)
                ->lockForUpdate()
                ->get();

            return $this->discard($batches, $type, $userId, $note);
        });
    }

    /**
     * @return array{batches: int, quantity: int}
     */
    public function expired(StockMovementType $type, int $userId, ?string $note = null): array
    {
        return DB::transaction(function () use ($type, $userId, $note) {
            $batches = Batch::query()
                ->expired()
                ->lockForUpdate()
                ->get();

            return [
                'batches' => $batches->count(),
                'quantity' => $this->discard($batches, $type, $userId, $note),
            ];
        });
    }

    /**
     * @param  Collection<int, Batch>  $batches
     */
    private function discard(Collection $batches, StockMovementType $type, int $userId, ?string $note): int
    {
        $quantity = 0;

        foreach ($batches as $batch) {
            $remaining = $batch->quantity_remaining;

            $this->writeOffStock->execute($batch->id, $remaining, $type, $userId, $note);

            $quantity += $remaining;
        }

        return $quantity;
    }
}

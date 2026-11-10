<?php

namespace App\Actions;

use App\Enums\StockMovementType;
use App\Exceptions\InvalidStockQuantityException;
use App\Models\Batch;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class WriteOffStock
{
    public function execute(
        int $batchId,
        int $quantity,
        StockMovementType $type,
        int $userId,
        ?string $note = null,
    ): StockMovement {
        if (! in_array($type, [StockMovementType::Damaged, StockMovementType::Expired], true)) {
            throw new InvalidArgumentException('Write-off type must be damaged or expired.');
        }

        return DB::transaction(function () use ($batchId, $quantity, $type, $userId, $note) {
            $batch = Batch::query()->lockForUpdate()->findOrFail($batchId);

            if ($quantity <= 0 || $quantity > $batch->quantity_remaining) {
                throw new InvalidStockQuantityException('Write-off quantity must be greater than zero and not exceed the batch remaining.');
            }

            $batch->quantity_remaining -= $quantity;
            $batch->save();

            return StockMovement::create([
                'product_id' => $batch->product_id,
                'batch_id' => $batch->id,
                'user_id' => $userId,
                'type' => $type,
                'quantity' => -$quantity,
                'note' => $note,
            ]);
        });
    }
}

<?php

namespace App\Actions;

use App\Enums\StockMovementType;
use App\Models\Batch;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReceiveStock
{
    public function execute(int $productId, int $packs, string $expiryDate, string $receivedAt, int $userId): Batch
    {
        return DB::transaction(function () use ($productId, $packs, $expiryDate, $receivedAt, $userId) {
            $product = Product::query()->findOrFail($productId);
            $units = $packs * $product->units_per_pack;

            $batch = Batch::create([
                'product_id' => $product->id,
                'expiry_date' => Carbon::parse($expiryDate)->endOfMonth()->toDateString(),
                'quantity_received' => $units,
                'quantity_remaining' => $units,
                'received_at' => $receivedAt,
            ]);

            StockMovement::create([
                'product_id' => $product->id,
                'batch_id' => $batch->id,
                'user_id' => $userId,
                'type' => StockMovementType::Received,
                'quantity' => $units,
            ]);

            return $batch;
        });
    }
}

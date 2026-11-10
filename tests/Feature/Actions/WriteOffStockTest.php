<?php

namespace Tests\Feature\Actions;

use App\Actions\WriteOffStock;
use App\Enums\StockMovementType;
use App\Exceptions\InvalidStockQuantityException;
use App\Models\Batch;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WriteOffStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_reduces_the_batch_and_rejects_quantity_above_remaining(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $batch = Batch::factory()->create([
            'product_id' => $product->id,
            'quantity_received' => 20,
            'quantity_remaining' => 20,
        ]);

        $movement = (new WriteOffStock)->execute(
            $batch->id,
            5,
            StockMovementType::Damaged,
            $user->id,
            'Broken during handling',
        );

        $this->assertSame(15, $batch->fresh()->quantity_remaining);
        $this->assertSame(-5, $movement->quantity);
        $this->assertSame(StockMovementType::Damaged, $movement->type);
        $this->assertDatabaseHas('stock_movements', [
            'batch_id' => $batch->id,
            'type' => 'damaged',
            'quantity' => -5,
        ]);

        try {
            (new WriteOffStock)->execute($batch->id, 16, StockMovementType::Expired, $user->id);
            $this->fail('Expected InvalidStockQuantityException.');
        } catch (InvalidStockQuantityException) {
            //
        }

        $this->assertSame(15, $batch->fresh()->quantity_remaining);
    }
}

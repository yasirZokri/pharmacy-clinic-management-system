<?php

namespace Tests\Feature\Actions;

use App\Actions\ReceiveStock;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiveStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_receives_stock_in_units_and_logs_the_movement(): void
    {
        $product = Product::factory()->create(['units_per_pack' => 20]);
        $user = User::factory()->create();

        $batch = (new ReceiveStock)->execute($product->id, 3, '2027-03-15', '2026-11-10', $user->id);

        $this->assertSame(60, $batch->quantity_received);
        $this->assertSame(60, $batch->quantity_remaining);
        $this->assertSame('2027-03-31', $batch->expiry_date->toDateString());
        $this->assertDatabaseHas('stock_movements', [
            'batch_id' => $batch->id,
            'type' => 'received',
            'quantity' => 60,
        ]);
    }
}

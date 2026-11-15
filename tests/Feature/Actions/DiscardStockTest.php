<?php

namespace Tests\Feature\Actions;

use App\Actions\DiscardStock;
use App\Actions\WriteOffStock;
use App\Enums\StockMovementType;
use App\Models\Batch;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class DiscardStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_discarding_all_product_stock_empties_every_batch_and_logs_movements(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $sale = Sale::factory()->create();

        $first = $this->batch($product, 10);
        $second = $this->batch($product, 5);
        $this->batch($product, 0);

        $this->actingAs($user)
            ->post(route('products.discard-stock', $product), [
                'reason' => 'damaged',
                'note' => 'Damaged in storage',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(0, $first->fresh()->quantity_remaining);
        $this->assertSame(0, $second->fresh()->quantity_remaining);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseHas('stock_movements', [
            'batch_id' => $first->id,
            'user_id' => $user->id,
            'type' => 'damaged',
            'quantity' => -10,
            'note' => 'Damaged in storage',
        ]);

        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertDatabaseHas('sales', ['id' => $sale->id]);
    }

    public function test_discarding_expired_stock_only_empties_expired_batches(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Mixed Product']);

        $expired = $this->batch($product, 10, today()->subDay()->toDateString());
        $active = $this->batch($product, 20, today()->addMonth()->toDateString());

        $otherExpired = $this->batch(
            Product::factory()->create(['name' => 'Other Expired']),
            5,
            today()->subWeek()->toDateString(),
        );

        $this->actingAs($user)
            ->post(route('stock.discard-expired'), ['reason' => 'expired'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(0, $expired->fresh()->quantity_remaining);
        $this->assertSame(0, $otherExpired->fresh()->quantity_remaining);
        $this->assertSame(20, $active->fresh()->quantity_remaining);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseHas('stock_movements', [
            'batch_id' => $expired->id,
            'type' => 'expired',
            'quantity' => -10,
        ]);

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_a_failure_rolls_back_every_change(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $first = $this->batch($product, 10);
        $second = $this->batch($product, 5);

        $real = new WriteOffStock;
        $calls = 0;

        $writeOff = Mockery::mock(WriteOffStock::class);
        $writeOff->shouldReceive('execute')->andReturnUsing(
            function (...$arguments) use (&$calls, $real) {
                $calls++;

                if ($calls === 2) {
                    throw new RuntimeException('Forced failure.');
                }

                return $real->execute(...$arguments);
            },
        );

        $this->app->instance(WriteOffStock::class, $writeOff);

        try {
            $this->app->make(DiscardStock::class)
                ->forProduct($product, StockMovementType::Damaged, $user->id);
            $this->fail('Expected RuntimeException.');
        } catch (RuntimeException) {
            //
        }

        $this->assertSame(10, $first->fresh()->quantity_remaining);
        $this->assertSame(5, $second->fresh()->quantity_remaining);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    private function batch(Product $product, int $quantity, ?string $expiryDate = null): Batch
    {
        return Batch::factory()->create([
            'product_id' => $product->id,
            'expiry_date' => $expiryDate ?? today()->addYear()->toDateString(),
            'quantity_received' => $quantity,
            'quantity_remaining' => $quantity,
        ]);
    }
}

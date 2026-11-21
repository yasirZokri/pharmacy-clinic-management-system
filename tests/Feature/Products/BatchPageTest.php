<?php

namespace Tests\Feature\Products;

use App\Enums\StockMovementType;
use App\Models\Batch;
use App\Models\Product;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_button_fills_the_quantity_and_full_write_off_works(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $batch = $this->batch($product, 10, today()->addYear());

        $this->actingAs($user)
            ->get(route('products.batches.index', $product))
            ->assertOk()
            ->assertSee('quantity = 10', false);

        $this->post(route('batches.write-off', $batch), [
            'type' => 'damaged',
            'quantity' => 10,
        ])->assertRedirect();

        $this->assertSame(0, $batch->fresh()->quantity_remaining);
    }

    public function test_empty_batches_are_hidden_until_toggled(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $this->batch($product, 0, today()->addYear());

        $this->actingAs($user)
            ->get(route('products.batches.index', $product))
            ->assertOk()
            ->assertDontSee('Empty')
            ->assertSee('Show empty batches');

        $this->get(route('products.batches.index', ['product' => $product, 'show_empty' => 1]))
            ->assertOk()
            ->assertSee('Empty')
            ->assertSee('Hide empty batches');
    }

    public function test_batch_status_badges_follow_the_existing_rules(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $this->batch($product, 5, today()->subDay());
        $this->batch($product, 5, today()->addDays(30));
        $this->batch($product, 5, today()->addYear());

        $this->actingAs($user)
            ->get(route('products.batches.index', $product))
            ->assertOk()
            ->assertSee('Expired')
            ->assertSee('Near expiry')
            ->assertSee('OK');
    }

    public function test_only_untouched_batches_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $batch = $this->batch($product, 10, today()->addYear());

        $this->actingAs($user)->delete(route('batches.destroy', $batch))->assertRedirect();
        $this->assertDatabaseMissing('batches', ['id' => $batch->id]);
        $this->assertDatabaseMissing('stock_movements', ['batch_id' => $batch->id]);

        $used = $this->batch($product, 10, today()->addYear());
        SaleItem::factory()->create([
            'product_id' => $product->id,
            'batch_id' => $used->id,
        ]);

        $this->delete(route('batches.destroy', $used))
            ->assertRedirect()
            ->assertSessionHas('error', 'This batch has history. Use Write-off instead.');

        $this->assertDatabaseHas('batches', ['id' => $used->id]);

        $writtenOff = $this->batch($product, 10, today()->addYear());
        StockMovement::factory()->create([
            'product_id' => $product->id,
            'batch_id' => $writtenOff->id,
            'type' => StockMovementType::Damaged,
            'quantity' => -2,
        ]);

        $this->delete(route('batches.destroy', $writtenOff))
            ->assertRedirect()
            ->assertSessionHas('error', 'This batch has history. Use Write-off instead.');

        $this->assertDatabaseHas('batches', ['id' => $writtenOff->id]);
    }

    public function test_low_stock_badge_shows_for_the_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['reorder_level' => 100]);
        $this->batch($product, 10, today()->addYear());

        $this->actingAs($user)
            ->get(route('products.batches.index', $product))
            ->assertOk()
            ->assertSee('Low stock');
    }

    private function batch(Product $product, int $remaining, $expiry): Batch
    {
        $batch = Batch::factory()->create([
            'product_id' => $product->id,
            'quantity_received' => $remaining,
            'quantity_remaining' => $remaining,
            'expiry_date' => $expiry,
        ]);

        StockMovement::factory()->create([
            'product_id' => $product->id,
            'batch_id' => $batch->id,
            'type' => StockMovementType::Received,
            'quantity' => $remaining,
        ]);

        return $batch;
    }
}

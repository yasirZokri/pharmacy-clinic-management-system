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

    public function test_write_off_all_writes_off_the_full_quantity_with_other_note_and_hides_the_batch(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $batch = $this->batch($product, 10, today()->addYear());

        $this->actingAs($user)
            ->get(route('products.batches.index', $product))
            ->assertOk()
            ->assertSee('Write off all (10 units)')
            ->assertSee('formnovalidate', false)
            ->assertDontSee('>All</button>', false);

        $this->post(route('batches.write-off', $batch), [
            'type' => 'other',
            'all' => 1,
            'note' => 'Wrong batch',
        ])->assertRedirect()->assertSessionHas('status', 'Stock written off.');

        $this->assertSame(0, $batch->fresh()->quantity_remaining);

        $movement = StockMovement::query()->where('batch_id', $batch->id)
            ->where('type', StockMovementType::Damaged)->sole();

        $this->assertSame(-10, $movement->quantity);
        $this->assertSame('Wrong batch', $movement->note);

        $this->get(route('products.batches.index', $product))
            ->assertOk()
            ->assertDontSee('write-off-'.$batch->id, false);
    }

    public function test_write_off_all_uses_the_real_remaining_quantity_not_the_browser_quantity(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $first = $this->batch($product, 10, today()->addYear());
        $second = $this->batch($product, 7, today()->addYear());

        $this->actingAs($user)->post(route('batches.write-off', $first), [
            'type' => 'damaged',
            'all' => 1,
            'quantity' => 999,
        ])->assertRedirect();

        $this->post(route('batches.write-off', $second), [
            'type' => 'expired',
            'all' => 1,
        ])->assertRedirect();

        $this->assertSame(0, $first->fresh()->quantity_remaining);
        $this->assertSame(0, $second->fresh()->quantity_remaining);

        $this->assertSame(-10, StockMovement::query()->where('batch_id', $first->id)
            ->where('type', StockMovementType::Damaged)->sole()->quantity);
        $this->assertSame(-7, StockMovement::query()->where('batch_id', $second->id)
            ->where('type', StockMovementType::Expired)->sole()->quantity);
    }

    public function test_write_off_all_on_an_empty_batch_shows_info_and_creates_no_movement(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $empty = $this->batch($product, 0, today()->addYear());
        $visible = $this->batch($product, 5, today()->addYear());

        $this->actingAs($user)
            ->get(route('products.batches.index', $product))
            ->assertOk()
            ->assertSee('Write off all (5 units)')
            ->assertDontSee('>All</button>', false);

        $this->post(route('batches.write-off', $empty), [
            'type' => 'damaged',
            'all' => 1,
        ])->assertRedirect()->assertSessionHas('info', 'This batch is already empty.');

        $this->assertFalse(StockMovement::query()->where('batch_id', $empty->id)
            ->where('type', StockMovementType::Damaged)->exists());
        $this->assertSame(5, $visible->fresh()->quantity_remaining);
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

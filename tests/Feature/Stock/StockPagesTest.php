<?php

namespace Tests\Feature\Stock;

use App\Models\Batch;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $product = Product::factory()->create();

        $this->get(route('products.batches.index', $product))->assertRedirect(route('login'));
        $this->get(route('stock.index'))->assertRedirect(route('login'));
    }

    public function test_receive_stock_creates_a_batch_and_a_received_movement(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['units_per_pack' => 12]);

        $this->actingAs($user)->post(route('products.batches.store', $product), [
            'packs' => 5,
            'expiry_month' => '2027-03',
            'received_at' => '2026-11-11',
        ])->assertRedirect();

        $batch = Batch::sole();

        $this->assertSame(60, $batch->quantity_received);
        $this->assertSame(60, $batch->quantity_remaining);
        $this->assertSame('2027-03-31', $batch->expiry_date->toDateString());
        $this->assertDatabaseHas('stock_movements', [
            'batch_id' => $batch->id,
            'user_id' => $user->id,
            'type' => 'received',
            'quantity' => 60,
        ]);
    }

    public function test_receive_stock_validation_fails_on_bad_input(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)->post(route('products.batches.store', $product), [
            'packs' => 0,
            'expiry_month' => 'not-a-month',
            'received_at' => 'yesterday',
        ])->assertSessionHasErrors(['packs', 'expiry_month', 'received_at']);

        $this->assertDatabaseCount('batches', 0);
    }

    public function test_write_off_reduces_the_batch_and_logs_the_movement(): void
    {
        $user = User::factory()->create();
        $batch = Batch::factory()->create([
            'quantity_received' => 20,
            'quantity_remaining' => 20,
        ]);

        $this->actingAs($user)->post(route('batches.write-off', $batch), [
            'type' => 'damaged',
            'quantity' => 5,
            'note' => 'Broken during handling',
        ])->assertRedirect();

        $this->assertSame(15, $batch->fresh()->quantity_remaining);
        $this->assertDatabaseHas('stock_movements', [
            'batch_id' => $batch->id,
            'user_id' => $user->id,
            'type' => 'damaged',
            'quantity' => -5,
        ]);
    }

    public function test_write_off_above_remaining_shows_an_error_and_changes_nothing(): void
    {
        $user = User::factory()->create();
        $batch = Batch::factory()->create([
            'quantity_received' => 20,
            'quantity_remaining' => 20,
        ]);

        $this->actingAs($user)->post(route('batches.write-off', $batch), [
            'type' => 'expired',
            'quantity' => 21,
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertSame(20, $batch->fresh()->quantity_remaining);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_stock_overview_filters_return_matching_products(): void
    {
        $user = User::factory()->create();

        $low = Product::factory()->create(['name' => 'Low Product', 'reorder_level' => 50]);
        Batch::factory()->create([
            'product_id' => $low->id,
            'quantity_remaining' => 10,
            'expiry_date' => now()->addYear()->toDateString(),
        ]);

        $near = Product::factory()->create(['name' => 'Near Product', 'reorder_level' => 0]);
        Batch::factory()->create([
            'product_id' => $near->id,
            'quantity_remaining' => 10,
            'expiry_date' => now()->addDays(30)->toDateString(),
        ]);

        $expired = Product::factory()->create(['name' => 'Expired Product', 'reorder_level' => 0]);
        Batch::factory()->create([
            'product_id' => $expired->id,
            'quantity_remaining' => 10,
            'expiry_date' => now()->subDay()->toDateString(),
        ]);

        $lowNames = $this->actingAs($user)
            ->get(route('stock.index', ['filter' => 'low']))
            ->viewData('products')->pluck('name');
        $this->assertTrue($lowNames->contains('Low Product'));
        $this->assertFalse($lowNames->contains('Near Product'));

        $nearNames = $this->actingAs($user)
            ->get(route('stock.index', ['filter' => 'near-expiry']))
            ->viewData('products')->pluck('name');
        $this->assertTrue($nearNames->contains('Near Product'));
        $this->assertFalse($nearNames->contains('Low Product'));
        $this->assertFalse($nearNames->contains('Expired Product'));

        $expiredNames = $this->actingAs($user)
            ->get(route('stock.index', ['filter' => 'expired']))
            ->viewData('products')->pluck('name');
        $this->assertTrue($expiredNames->contains('Expired Product'));
        $this->assertFalse($expiredNames->contains('Low Product'));
        $this->assertFalse($expiredNames->contains('Near Product'));
    }

    public function test_products_list_and_stock_overview_agree_on_current_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Consistent Product']);

        Batch::factory()->create([
            'product_id' => $product->id,
            'quantity_remaining' => 10,
            'expiry_date' => now()->addMonth()->toDateString(),
        ]);

        Batch::factory()->create([
            'product_id' => $product->id,
            'quantity_remaining' => 5,
            'expiry_date' => now()->subDay()->toDateString(),
        ]);

        $listed = $this->actingAs($user)->get(route('products.index'))->viewData('products')->first();
        $overview = $this->actingAs($user)->get(route('stock.index'))->viewData('products')->first();

        $this->assertSame(10, (int) $listed->current_stock);
        $this->assertSame(10, (int) $overview->current_stock);
        $this->assertSame($listed->currentStock(), $overview->currentStock());
    }
}

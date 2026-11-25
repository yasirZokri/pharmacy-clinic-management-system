<?php

namespace Tests\Feature\Sales;

use App\Models\Batch;
use App\Models\Product;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesCounterTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_returns_active_products_and_flags_unavailable_ones(): void
    {
        $user = User::factory()->create();

        $available = $this->product(['name' => 'Amoxicillin 500mg']);
        $this->batch($available, 20, now()->addMonth()->toDateString());

        $outOfStock = $this->product(['name' => 'Amoxicillin syrup']);

        $expiredOnly = $this->product(['name' => 'Amoxicillin capsules']);
        $this->batch($expiredOnly, 10, now()->subDay()->toDateString());

        $inactive = $this->product(['name' => 'Amoxicillin inactive', 'is_active' => false]);
        $this->batch($inactive, 50, now()->addMonth()->toDateString());

        $response = $this->actingAs($user)
            ->getJson(route('sales.search', ['search' => 'amox']))
            ->assertOk();

        $products = collect($response->json('suggestions'))->keyBy('id');

        $this->assertCount(3, $products);
        $this->assertArrayNotHasKey($inactive->id, $products->all());

        $this->assertTrue($products[$available->id]['available']);
        $this->assertSame(20, $products[$available->id]['stock']);
        $this->assertNull($products[$available->id]['reason']);

        $this->assertFalse($products[$outOfStock->id]['available']);
        $this->assertSame('Out of stock', $products[$outOfStock->id]['reason']);

        $this->assertFalse($products[$expiredOnly->id]['available']);
        $this->assertSame('Only expired stock', $products[$expiredOnly->id]['reason']);

        $this->actingAs($user)
            ->getJson(route('sales.search', ['search' => '']))
            ->assertOk()
            ->assertJsonCount(0, 'suggestions');
    }

    public function test_search_json_has_every_field_the_cart_reads(): void
    {
        $user = User::factory()->create();

        $unitOnly = $this->product([
            'name' => 'Search Unit Only',
            'units_per_pack' => 10,
            'strip_price' => null,
            'units_per_strip' => null,
            'pack_price' => null,
        ]);
        $unitPack = $this->product([
            'name' => 'Search Unit Pack',
            'units_per_pack' => 10,
            'strip_price' => null,
            'units_per_strip' => null,
            'pack_price' => 20.00,
        ]);
        $allTypes = $this->product([
            'name' => 'Search All Types',
            'units_per_pack' => 20,
            'units_per_strip' => 10,
            'strip_price' => 5.50,
            'pack_price' => 10.00,
        ]);

        foreach ([$unitOnly, $unitPack, $allTypes] as $product) {
            $this->batch($product, 100, now()->addMonth()->toDateString());
        }

        $suggestions = collect($this->actingAs($user)
            ->getJson(route('sales.search', ['search' => 'Search']))
            ->assertOk()
            ->json('suggestions'))->keyBy('id');

        foreach ([$unitOnly, $unitPack, $allTypes] as $product) {
            foreach (['sellable_types', 'stock', 'units_per_pack', 'units_per_strip', 'unit_price', 'strip_price', 'pack_price', 'available'] as $field) {
                $this->assertArrayHasKey($field, $suggestions[$product->id]);
            }
        }

        $this->assertSame(['unit'], $suggestions[$unitOnly->id]['sellable_types']);
        $this->assertSame(['unit', 'pack'], $suggestions[$unitPack->id]['sellable_types']);
        $this->assertSame(['unit', 'strip', 'pack'], $suggestions[$allTypes->id]['sellable_types']);
    }

    public function test_selling_by_unit_deducts_the_correct_quantity(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        $batch = $this->batch($product, 100, now()->addMonth()->toDateString());

        $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                ['product_id' => $product->id, 'mode' => 'unit', 'quantity' => 3],
            ],
        ])->assertRedirect(route('sales.create'))->assertSessionHas('status');

        $this->assertSame(97, $batch->fresh()->quantity_remaining);
        $this->assertDatabaseHas('sales', [
            'user_id' => $user->id,
            'patient_id' => null,
            'total_amount' => '7.50',
            'paid_amount' => '7.50',
        ]);
        $this->assertDatabaseHas('sale_items', [
            'batch_id' => $batch->id,
            'quantity' => 3,
            'unit_price' => '2.50',
            'line_total' => '7.50',
        ]);
        $this->assertDatabaseCount('debts', 0);
    }

    public function test_selling_by_pack_deducts_quantity_times_pack_size(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        $batch = $this->batch($product, 100, now()->addMonth()->toDateString());

        $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                ['product_id' => $product->id, 'mode' => 'pack', 'quantity' => 2],
            ],
        ])->assertRedirect(route('sales.create'));

        $this->assertSame(80, $batch->fresh()->quantity_remaining);
        $this->assertDatabaseHas('sales', ['total_amount' => '50.00']);
        $this->assertDatabaseHas('sale_items', [
            'unit_type' => 'pack',
            'quantity' => 2,
            'unit_price' => '25.00',
            'line_total' => '50.00',
        ]);
    }

    public function test_selling_by_strip_uses_the_independent_strip_price(): void
    {
        $user = User::factory()->create();
        $product = $this->product([
            'units_per_strip' => 10,
            'strip_price' => 5.50,
        ]);
        $batch = $this->batch($product, 100, now()->addMonth()->toDateString());

        $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                ['product_id' => $product->id, 'mode' => 'strip', 'quantity' => 2],
            ],
        ])->assertRedirect(route('sales.create'));

        $this->assertSame(80, $batch->fresh()->quantity_remaining);
        $this->assertDatabaseHas('sales', ['total_amount' => '11.00']);
        $this->assertDatabaseHas('sale_items', [
            'unit_type' => 'strip',
            'quantity' => 2,
            'unit_price' => '5.50',
            'line_total' => '11.00',
        ]);
    }

    public function test_a_type_without_its_own_price_cannot_be_sold(): void
    {
        $user = User::factory()->create();
        $product = $this->product([
            'units_per_strip' => 10,
            'strip_price' => null,
            'pack_price' => null,
        ]);
        $this->batch($product, 100, now()->addMonth()->toDateString());

        $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                ['product_id' => $product->id, 'mode' => 'strip', 'quantity' => 1],
            ],
        ])->assertRedirect()->assertSessionHas('error', "{$product->name} has no price set for strip sales.");

        $this->assertDatabaseCount('sales', 0);

        $noStripSize = $this->product([
            'name' => 'No strip size',
            'units_per_strip' => null,
            'strip_price' => 5.50,
        ]);
        $this->batch($noStripSize, 100, now()->addMonth()->toDateString());

        $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                ['product_id' => $noStripSize->id, 'mode' => 'strip', 'quantity' => 1],
            ],
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_later_price_edits_do_not_change_an_old_sale_snapshot(): void
    {
        $user = User::factory()->create();
        $product = $this->product(['pack_price' => 10.00]);
        $this->batch($product, 100, now()->addMonth()->toDateString());

        $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                ['product_id' => $product->id, 'mode' => 'pack', 'quantity' => 1],
            ],
        ])->assertRedirect();

        $this->actingAs($user)->patch(route('products.update', $product), [
            'name' => $product->name,
            'units_per_pack' => 10,
            'unit_price' => 9.00,
            'strip_price' => '',
            'pack_price' => 99.00,
            'reorder_level' => 5,
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('sale_items', [
            'product_id' => $product->id,
            'unit_type' => 'pack',
            'quantity' => 1,
            'unit_price' => '10.00',
            'line_total' => '10.00',
        ]);
    }

    public function test_stock_comes_from_the_earliest_expiry_batch_and_skips_expired_batches(): void
    {
        $user = User::factory()->create();
        $product = $this->product();

        $expired = $this->batch($product, 50, now()->subDay()->toDateString());
        $first = $this->batch($product, 5, now()->addMonth()->toDateString());
        $second = $this->batch($product, 20, now()->addMonths(2)->toDateString());

        $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                ['product_id' => $product->id, 'mode' => 'unit', 'quantity' => 12],
            ],
        ])->assertRedirect(route('sales.create'));

        $items = SaleItem::query()->orderBy('id')->get();

        $this->assertCount(2, $items);
        $this->assertSame($first->id, $items[0]->batch_id);
        $this->assertSame(5, $items[0]->quantity);
        $this->assertSame($second->id, $items[1]->batch_id);
        $this->assertSame(7, $items[1]->quantity);

        $this->assertSame(50, $expired->fresh()->quantity_remaining);
        $this->assertSame(0, $first->fresh()->quantity_remaining);
        $this->assertSame(13, $second->fresh()->quantity_remaining);
    }

    public function test_insufficient_stock_shows_a_friendly_error_and_saves_nothing(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        $batch = $this->batch($product, 5, now()->addMonth()->toDateString());

        $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                ['product_id' => $product->id, 'mode' => 'unit', 'quantity' => 6],
            ],
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertCount(1, session()->getOldInput('items'));
        $this->assertSame(5, $batch->fresh()->quantity_remaining);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_server_ignores_tampered_prices_and_totals_sent_by_the_browser(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        $this->batch($product, 100, now()->addMonth()->toDateString());

        $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                [
                    'product_id' => $product->id,
                    'mode' => 'unit',
                    'quantity' => 10,
                    'unit_price' => 0.01,
                    'line_total' => 0.01,
                ],
            ],
            'total_amount' => 0.01,
            'paid_amount' => 0.01,
        ])->assertRedirect(route('sales.create'));

        $this->assertDatabaseHas('sales', [
            'total_amount' => '25.00',
            'paid_amount' => '25.00',
        ]);
        $this->assertDatabaseHas('sale_items', [
            'quantity' => 10,
            'unit_price' => '2.50',
            'line_total' => '25.00',
        ]);
    }

    public function test_guests_cannot_access_sales_and_an_empty_cart_is_rejected(): void
    {
        $this->get(route('sales.create'))->assertRedirect(route('login'));
        $this->get(route('sales.search', ['search' => 'amox']))->assertRedirect(route('login'));
        $this->post(route('sales.store'), [])->assertRedirect(route('login'));

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('sales.create'))
            ->assertOk()
            ->assertSee('Sales counter')
            ->assertSee('Confirm sale');

        $this->actingAs($user)
            ->post(route('sales.store'), ['items' => []])
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_a_successful_sale_records_items_and_stock_movements_with_a_price_snapshot(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        $batch = $this->batch($product, 30, now()->addMonth()->toDateString());

        $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                ['product_id' => $product->id, 'mode' => 'unit', 'quantity' => 4],
            ],
        ])->assertRedirect(route('sales.create'));

        $item = SaleItem::query()->sole();

        $this->assertSame($product->id, $item->product_id);
        $this->assertSame($batch->id, $item->batch_id);
        $this->assertSame(4, $item->quantity);
        $this->assertSame('2.50', $item->unit_price);
        $this->assertSame('10.00', $item->line_total);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'batch_id' => $batch->id,
            'sale_item_id' => $item->id,
            'type' => 'dispensed',
            'quantity' => -4,
        ]);
    }

    private function product(array $attributes = []): Product
    {
        return Product::factory()->create([
            'units_per_pack' => 10,
            'unit_price' => 2.50,
            'pack_price' => 25.00,
            ...$attributes,
        ]);
    }

    private function batch(Product $product, int $quantity, string $expiryDate): Batch
    {
        return Batch::factory()->create([
            'product_id' => $product->id,
            'expiry_date' => $expiryDate,
            'quantity_received' => $quantity,
            'quantity_remaining' => $quantity,
        ]);
    }
}

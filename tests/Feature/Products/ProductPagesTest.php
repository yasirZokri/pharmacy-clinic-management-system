<?php

namespace Tests\Feature\Products;

use App\Models\Batch;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('products.index'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_list_and_search_products(): void
    {
        $user = User::factory()->create();
        Product::factory()->create(['name' => 'Paracetamol 500mg']);
        Product::factory()->create(['name' => 'Amoxicillin 250mg']);

        $this->actingAs($user)
            ->get(route('products.index', ['search' => 'Paracetamol']))
            ->assertOk()
            ->assertSee('Paracetamol 500mg')
            ->assertDontSee('Amoxicillin 250mg');
    }

    public function test_store_creates_a_product_and_requires_at_least_one_price(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('products.store'), [
            'name' => 'Ibuprofen 400mg',
            'units_per_pack' => 20,
            'pack_price' => '12.50',
            'unit_price' => '',
            'reorder_level' => 30,
        ])->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'name' => 'Ibuprofen 400mg',
            'units_per_pack' => 20,
        ]);

        $this->actingAs($user)->post(route('products.store'), [
            'name' => 'No Price Product',
            'units_per_pack' => 10,
            'pack_price' => '',
            'unit_price' => '',
            'reorder_level' => 5,
        ])->assertSessionHasErrors(['pack_price', 'unit_price']);

        $this->assertDatabaseMissing('products', ['name' => 'No Price Product']);
    }

    public function test_store_keeps_all_three_prices_independent(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('products.store'), [
            'name' => 'Independent Prices',
            'units_per_pack' => 20,
            'units_per_strip' => 10,
            'unit_price' => '0.50',
            'strip_price' => '5.50',
            'pack_price' => '10.00',
            'reorder_level' => 5,
        ])->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'name' => 'Independent Prices',
            'units_per_pack' => 20,
            'units_per_strip' => 10,
            'unit_price' => '0.50',
            'strip_price' => '5.50',
            'pack_price' => '10.00',
        ]);
    }

    public function test_update_works_and_keeps_name_uniqueness(): void
    {
        $user = User::factory()->create();
        Product::factory()->create(['name' => 'Aspirin']);
        $product = Product::factory()->create(['name' => 'Paracetamol']);

        $payload = [
            'name' => 'Aspirin',
            'units_per_pack' => 10,
            'pack_price' => '5.00',
            'unit_price' => '',
            'reorder_level' => 5,
            'is_active' => '1',
        ];

        $this->actingAs($user)
            ->patch(route('products.update', $product), $payload)
            ->assertSessionHasErrors('name');

        $this->actingAs($user)
            ->patch(route('products.update', $product), [...$payload, 'name' => 'Paracetamol', 'reorder_level' => 15])
            ->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Paracetamol',
            'reorder_level' => 15,
        ]);
    }

    public function test_toggle_active_flips_the_flag(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['is_active' => true]);

        $this->actingAs($user)
            ->patch(route('products.toggle-active', $product))
            ->assertRedirect();

        $this->assertFalse($product->fresh()->is_active);

        $this->actingAs($user)
            ->patch(route('products.toggle-active', $product))
            ->assertRedirect();

        $this->assertTrue($product->fresh()->is_active);
    }

    public function test_current_stock_ignores_expired_batches(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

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

        $response = $this->actingAs($user)->get(route('products.index'))->assertOk();

        $listed = $response->viewData('products')->first();

        $this->assertSame(10, (int) $listed->current_stock);
    }
}

<?php

namespace Tests\Feature\Search;

use App\Models\Batch;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_names_starting_with_the_term_are_ranked_first(): void
    {
        Product::factory()->create(['name' => 'Apan']);
        Product::factory()->create(['name' => 'Panadol']);
        Product::factory()->create(['name' => 'Paracetamol']);

        $this->assertSame(
            ['Panadol', 'Paracetamol', 'Apan'],
            Product::searchByName('pa')->pluck('name')->all(),
        );
    }

    public function test_search_is_case_insensitive_and_works_from_one_character(): void
    {
        Product::factory()->create(['name' => 'Panadol']);

        $this->assertSame(['Panadol'], Product::searchByName('p')->pluck('name')->all());
        $this->assertSame(['Panadol'], Product::searchByName('PAN')->pluck('name')->all());
    }

    public function test_percent_and_underscore_are_treated_as_literal_characters(): void
    {
        Product::factory()->create(['name' => 'Discount 50%']);
        Product::factory()->create(['name' => 'Discount 50X']);
        Product::factory()->create(['name' => 'Code A_B']);
        Product::factory()->create(['name' => 'Code AXB']);

        $this->assertSame(['Discount 50%'], Product::searchByName('%')->pluck('name')->all());
        $this->assertSame(['Code A_B'], Product::searchByName('_')->pluck('name')->all());
    }

    public function test_sales_search_returns_at_most_eight_available_products_and_flags_unavailable_ones(): void
    {
        $user = User::factory()->create();

        foreach (range('B', 'I') as $letter) {
            $product = Product::factory()->create(['name' => "Panadol {$letter}"]);
            $this->batch($product, 20, now()->addMonth()->toDateString());
        }

        $outOfStock = Product::factory()->create(['name' => 'Panadol A Out']);

        $expiredOnly = Product::factory()->create(['name' => 'Panadol A Expired']);
        $this->batch($expiredOnly, 10, now()->subDay()->toDateString());

        $inactive = Product::factory()->create(['name' => 'Panadol A Inactive', 'is_active' => false]);
        $this->batch($inactive, 20, now()->addMonth()->toDateString());

        $deleted = Product::factory()->create(['name' => 'Panadol A Deleted']);
        $this->batch($deleted, 20, now()->addMonth()->toDateString());
        $deleted->delete();

        $response = $this->actingAs($user)
            ->getJson(route('sales.search', ['search' => 'panadol']))
            ->assertOk();

        $suggestions = collect($response->json('suggestions'))->keyBy('id');

        $this->assertCount(8, $suggestions);
        $this->assertArrayNotHasKey($inactive->id, $suggestions->all());
        $this->assertArrayNotHasKey($deleted->id, $suggestions->all());

        $this->assertFalse($suggestions[$outOfStock->id]['available']);
        $this->assertSame('Out of stock', $suggestions[$outOfStock->id]['reason']);

        $this->assertFalse($suggestions[$expiredOnly->id]['available']);
        $this->assertSame('Only expired stock', $suggestions[$expiredOnly->id]['reason']);
    }

    public function test_products_suggest_requires_login_and_returns_at_most_eight_names(): void
    {
        $this->get(route('products.suggest', ['search' => 'panadol']))
            ->assertRedirect(route('login'));

        $user = User::factory()->create();

        foreach (range(1, 10) as $number) {
            Product::factory()->create(['name' => "Panadol {$number}"]);
        }

        $this->actingAs($user)
            ->getJson(route('products.suggest', ['search' => 'panadol']))
            ->assertOk()
            ->assertJsonCount(8, 'suggestions');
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

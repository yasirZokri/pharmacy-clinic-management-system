<?php

namespace Tests\Feature\Actions;

use App\Actions\DispenseSale;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\MissingProductPriceException;
use App\Exceptions\PatientRequiredException;
use App\Models\Batch;
use App\Models\Patient;
use App\Models\Product;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DispenseSaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_happy_path_decreases_stock_and_records_sale_and_movement(): void
    {
        $user = User::factory()->create();
        $patient = Patient::factory()->create();
        $product = $this->product();
        $batch = $this->batch($product, 100, now()->addMonth()->toDateString());

        $sale = (new DispenseSale)->execute(
            $user->id,
            $patient->id,
            null,
            [['product_id' => $product->id, 'quantity' => 10]],
            25.00,
        );

        $this->assertSame('25.00', $sale->total_amount);
        $this->assertSame('25.00', $sale->paid_amount);
        $this->assertSame(90, $batch->fresh()->quantity_remaining);

        $item = SaleItem::sole();
        $this->assertSame(10, $item->quantity);
        $this->assertSame('2.50', $item->unit_price);
        $this->assertSame('25.00', $item->line_total);
        $this->assertDatabaseHas('stock_movements', [
            'sale_item_id' => $item->id,
            'type' => 'dispensed',
            'quantity' => -10,
        ]);
        $this->assertDatabaseCount('debts', 0);
    }

    public function test_takes_the_earliest_expiry_batch_first_and_spans_batches(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        $first = $this->batch($product, 5, now()->addMonth()->toDateString());
        $second = $this->batch($product, 20, now()->addMonths(2)->toDateString());

        (new DispenseSale)->execute(
            $user->id,
            null,
            null,
            [['product_id' => $product->id, 'quantity' => 12]],
            30.00,
        );

        $items = SaleItem::orderBy('id')->get();

        $this->assertCount(2, $items);
        $this->assertSame($first->id, $items[0]->batch_id);
        $this->assertSame(5, $items[0]->quantity);
        $this->assertSame($second->id, $items[1]->batch_id);
        $this->assertSame(7, $items[1]->quantity);
        $this->assertSame(0, $first->fresh()->quantity_remaining);
        $this->assertSame(13, $second->fresh()->quantity_remaining);
    }

    public function test_skips_expired_batches(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        $expired = $this->batch($product, 50, now()->subDay()->toDateString());
        $valid = $this->batch($product, 20, now()->addMonth()->toDateString());

        (new DispenseSale)->execute(
            $user->id,
            null,
            null,
            [['product_id' => $product->id, 'quantity' => 10]],
            25.00,
        );

        $this->assertSame(50, $expired->fresh()->quantity_remaining);
        $this->assertSame(10, $valid->fresh()->quantity_remaining);
        $this->assertSame($valid->id, SaleItem::sole()->batch_id);
    }

    public function test_insufficient_stock_throws_and_rolls_everything_back(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        $batch = $this->batch($product, 5, now()->addMonth()->toDateString());

        try {
            (new DispenseSale)->execute(
                $user->id,
                null,
                null,
                [['product_id' => $product->id, 'quantity' => 6]],
                15.00,
            );
            $this->fail('Expected InsufficientStockException.');
        } catch (InsufficientStockException) {
            //
        }

        $this->assertSame(5, $batch->fresh()->quantity_remaining);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_partial_payment_creates_a_debt_and_unpaid_sale_needs_a_patient(): void
    {
        $user = User::factory()->create();
        $patient = Patient::factory()->create();
        $product = $this->product();
        $this->batch($product, 100, now()->addMonth()->toDateString());

        (new DispenseSale)->execute(
            $user->id,
            $patient->id,
            null,
            [['product_id' => $product->id, 'quantity' => 10]],
            10.00,
        );

        $this->assertDatabaseHas('debts', [
            'patient_id' => $patient->id,
            'amount' => 15.00,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        $this->expectException(PatientRequiredException::class);

        (new DispenseSale)->execute(
            $user->id,
            null,
            null,
            [['product_id' => $product->id, 'quantity' => 1]],
            0,
        );
    }

    public function test_independent_prices_are_used_for_each_type_and_stock_deducts_units(): void
    {
        $user = User::factory()->admin()->create();
        $product = Product::factory()->create([
            'units_per_pack' => 20,
            'units_per_strip' => 10,
            'unit_price' => 0.50,
            'strip_price' => 5.50,
            'pack_price' => 10.00,
        ]);
        $batch = $this->batch($product, 100, now()->addMonth()->toDateString());

        $sale = (new DispenseSale)->execute(
            $user->id,
            null,
            null,
            [
                ['product_id' => $product->id, 'unit_type' => 'unit', 'quantity' => 1],
                ['product_id' => $product->id, 'unit_type' => 'strip', 'quantity' => 1],
                ['product_id' => $product->id, 'unit_type' => 'pack', 'quantity' => 1],
            ],
            16.00,
        );

        $this->assertSame('16.00', $sale->total_amount);
        $this->assertSame(69, $batch->fresh()->quantity_remaining);

        $items = SaleItem::query()->orderBy('id')->get();

        $this->assertSame(['unit', 'strip', 'pack'], $items->pluck('unit_type')->all());
        $this->assertSame([1, 1, 1], $items->pluck('quantity')->all());
        $this->assertSame(['0.50', '5.50', '10.00'], $items->pluck('unit_price')->all());
        $this->assertSame(['0.50', '5.50', '10.00'], $items->pluck('line_total')->all());

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('16.00');
    }

    public function test_a_type_without_a_price_or_strip_size_is_rejected(): void
    {
        $user = User::factory()->create();
        $withoutPrice = Product::factory()->create([
            'units_per_pack' => 20,
            'units_per_strip' => 10,
            'unit_price' => 0.50,
            'strip_price' => null,
            'pack_price' => 10.00,
        ]);
        $withoutSize = Product::factory()->create([
            'units_per_pack' => 20,
            'units_per_strip' => null,
            'unit_price' => 0.50,
            'strip_price' => 5.50,
            'pack_price' => 10.00,
        ]);
        $this->batch($withoutPrice, 100, now()->addMonth()->toDateString());
        $this->batch($withoutSize, 100, now()->addMonth()->toDateString());

        foreach ([$withoutPrice, $withoutSize] as $product) {
            try {
                (new DispenseSale)->execute(
                    $user->id,
                    null,
                    null,
                    [['product_id' => $product->id, 'unit_type' => 'strip', 'quantity' => 1]],
                    5.50,
                );
                $this->fail('Expected MissingProductPriceException.');
            } catch (MissingProductPriceException $exception) {
                $this->assertStringContainsString('has no price for strip sales', $exception->getMessage());
            }
        }

        $this->assertDatabaseCount('sales', 0);
    }

    private function product(): Product
    {
        return Product::factory()->create([
            'units_per_pack' => 10,
            'unit_price' => 2.50,
            'pack_price' => null,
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

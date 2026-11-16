<?php

namespace Tests\Feature\Sales;

use App\Enums\DebtSource;
use App\Models\Batch;
use App\Models\Debt;
use App\Models\Patient;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreditSaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_credit_sale_deducts_stock_and_creates_a_sale_debt_for_the_remainder(): void
    {
        $user = User::factory()->create();
        $patient = Patient::factory()->create();
        $product = $this->product();
        $batch = $this->batch($product, 100);

        $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                ['product_id' => $product->id, 'mode' => 'unit', 'quantity' => 10],
            ],
            'payment_status' => 'credit',
            'patient_id' => $patient->id,
            'paid_now' => 10,
        ])->assertRedirect(route('sales.create'))->assertSessionHas('status');

        $sale = Sale::query()->sole();
        $debt = Debt::query()->sole();

        $this->assertSame(90, $batch->fresh()->quantity_remaining);
        $this->assertSame($patient->id, $sale->patient_id);
        $this->assertSame('25.00', $sale->total_amount);
        $this->assertSame('10.00', $sale->paid_amount);
        $this->assertSame($patient->id, $debt->patient_id);
        $this->assertSame($sale->id, $debt->sale_id);
        $this->assertSame(DebtSource::Sale, $debt->source);
        $this->assertSame('15.00', $debt->amount);
        $this->assertSame('0.00', $debt->paid_amount);
    }

    public function test_a_credit_sale_without_a_patient_is_rejected_and_changes_nothing(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        $batch = $this->batch($product, 100);

        $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                ['product_id' => $product->id, 'mode' => 'unit', 'quantity' => 1],
            ],
            'payment_status' => 'credit',
            'paid_now' => 0,
        ])->assertSessionHasErrors('patient_id');

        $this->assertSame(100, $batch->fresh()->quantity_remaining);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('debts', 0);
    }

    public function test_paid_now_must_be_less_than_the_sale_total_on_credit(): void
    {
        $user = User::factory()->create();
        $patient = Patient::factory()->create();
        $product = $this->product();
        $batch = $this->batch($product, 100);

        $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                ['product_id' => $product->id, 'mode' => 'unit', 'quantity' => 10],
            ],
            'payment_status' => 'credit',
            'patient_id' => $patient->id,
            'paid_now' => 25,
        ])->assertSessionHasErrors('paid_now');

        $this->assertSame(100, $batch->fresh()->quantity_remaining);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('debts', 0);
    }

    public function test_a_fully_paid_sale_stays_standalone_even_when_a_patient_is_sent(): void
    {
        $user = User::factory()->create();
        $patient = Patient::factory()->create();
        $product = $this->product();
        $this->batch($product, 100);

        $this->actingAs($user)->post(route('sales.store'), [
            'items' => [
                ['product_id' => $product->id, 'mode' => 'unit', 'quantity' => 2],
            ],
            'payment_status' => 'paid',
            'patient_id' => $patient->id,
            'paid_now' => 0,
        ])->assertRedirect(route('sales.create'));

        $sale = Sale::query()->sole();

        $this->assertNull($sale->patient_id);
        $this->assertSame('5.00', $sale->paid_amount);
        $this->assertDatabaseCount('debts', 0);
    }

    public function test_the_quote_endpoint_recalculates_the_total_on_the_server(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        $this->batch($product, 100);

        $this->actingAs($user)->postJson(route('sales.quote'), [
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
        ])->assertOk()->assertJsonPath('total', 25);
    }

    private function product(): Product
    {
        return Product::factory()->create([
            'units_per_pack' => 10,
            'unit_price' => 2.50,
            'pack_price' => null,
        ]);
    }

    private function batch(Product $product, int $quantity): Batch
    {
        return Batch::factory()->create([
            'product_id' => $product->id,
            'expiry_date' => now()->addMonth()->toDateString(),
            'quantity_received' => $quantity,
            'quantity_remaining' => $quantity,
        ]);
    }
}

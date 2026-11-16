<?php

namespace Tests\Feature\Debts;

use App\Enums\DebtSource;
use App\Enums\DebtStatus;
use App\Enums\VisitStatus;
use App\Models\Batch;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Patient;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DebtPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_debts_list_shows_open_debtors_with_counts_and_remaining_totals(): void
    {
        $user = User::factory()->create();

        $debtor = Patient::factory()->create(['name' => 'Debtor One', 'phone' => '+252600000001']);

        Debt::factory()->create([
            'patient_id' => $debtor->id,
            'source' => DebtSource::Sale,
            'amount' => 50,
            'paid_amount' => 10,
            'status' => DebtStatus::Partial,
        ]);

        Debt::factory()->create([
            'patient_id' => $debtor->id,
            'source' => DebtSource::Visit,
            'amount' => 20,
            'paid_amount' => 0,
            'status' => DebtStatus::Unpaid,
        ]);

        $paidPatient = Patient::factory()->create(['name' => 'Fully Paid']);

        Debt::factory()->create([
            'patient_id' => $paidPatient->id,
            'amount' => 30,
            'paid_amount' => 30,
            'status' => DebtStatus::Paid,
        ]);

        $response = $this->actingAs($user)
            ->get(route('debts.index'))
            ->assertOk()
            ->assertSee('Debtor One')
            ->assertDontSee('Fully Paid');

        $debtors = $response->viewData('debtors');

        $this->assertCount(1, $debtors);
        $this->assertSame(2, $debtors->first()->debts_count);
        $this->assertSame(
            60.0,
            round((float) $debtors->first()->debts_amount - (float) $debtors->first()->debts_paid, 2),
        );
        $response->assertSee('60.00');
    }

    public function test_the_debtor_detail_shows_visit_and_sale_debts_with_items_and_payments(): void
    {
        $user = User::factory()->create(['name' => 'Cashier One']);
        $patient = Patient::factory()->create();

        $visit = Visit::factory()->create([
            'patient_id' => $patient->id,
            'status' => VisitStatus::Finished,
        ]);

        $sale = Sale::factory()->create(['patient_id' => $patient->id]);
        $product = Product::factory()->create(['name' => 'Amoxicillin 500mg']);
        $batch = Batch::factory()->create(['product_id' => $product->id]);

        SaleItem::factory()->create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'batch_id' => $batch->id,
            'quantity' => 2,
            'unit_price' => 5,
            'line_total' => 10,
        ]);

        $saleDebt = Debt::factory()->create([
            'patient_id' => $patient->id,
            'sale_id' => $sale->id,
            'source' => DebtSource::Sale,
            'amount' => 15,
            'paid_amount' => 5,
            'status' => DebtStatus::Partial,
        ]);

        Debt::factory()->create([
            'patient_id' => $patient->id,
            'visit_id' => $visit->id,
            'source' => DebtSource::Visit,
            'amount' => 20,
            'paid_amount' => 0,
            'status' => DebtStatus::Unpaid,
        ]);

        DebtPayment::factory()->create([
            'debt_id' => $saleDebt->id,
            'user_id' => $user->id,
            'amount' => 5,
            'paid_at' => now(),
            'note' => 'Cash payment',
        ]);

        $response = $this->actingAs($user)
            ->get(route('debts.show', $patient))
            ->assertOk()
            ->assertSee('Medicine')
            ->assertSee('Visit')
            ->assertSee('Amoxicillin 500mg')
            ->assertSee('Cash payment')
            ->assertSee('Cashier One');

        $this->assertSame(30.0, $response->viewData('totalRemaining'));
        $this->assertSame(2, $response->viewData('openDebtsCount'));
    }

    public function test_payments_reduce_the_debt_and_reject_zero_or_overpayment(): void
    {
        $user = User::factory()->create();

        $debt = Debt::factory()->create([
            'amount' => 100,
            'paid_amount' => 0,
            'status' => DebtStatus::Unpaid,
        ]);

        $this->actingAs($user)->post(route('debts.payments.store', $debt), [
            'amount' => 40,
            'note' => 'Cash',
        ])->assertRedirect()->assertSessionHas('status');

        $debt->refresh();

        $this->assertSame('40.00', $debt->paid_amount);
        $this->assertSame(DebtStatus::Partial, $debt->status);
        $this->assertDatabaseHas('debt_payments', [
            'debt_id' => $debt->id,
            'user_id' => $user->id,
            'amount' => 40,
            'note' => 'Cash',
        ]);

        $this->actingAs($user)->post(route('debts.payments.store', $debt), [
            'amount' => 100,
        ])->assertRedirect()->assertSessionHas('error');

        $this->actingAs($user)->post(route('debts.payments.store', $debt), [
            'amount' => 0,
        ])->assertSessionHasErrors('amount');

        $this->assertSame('40.00', $debt->fresh()->paid_amount);
        $this->assertDatabaseCount('debt_payments', 1);
    }

    public function test_a_patient_with_an_open_debt_cannot_be_deleted(): void
    {
        $user = User::factory()->create();

        $patient = Patient::factory()->create();
        Debt::factory()->create([
            'patient_id' => $patient->id,
            'amount' => 20,
            'paid_amount' => 5,
            'status' => DebtStatus::Partial,
        ]);

        $this->actingAs($user)
            ->delete(route('patients.destroy', $patient))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('patients', ['id' => $patient->id]);

        $paidPatient = Patient::factory()->create();
        Debt::factory()->create([
            'patient_id' => $paidPatient->id,
            'amount' => 10,
            'paid_amount' => 10,
            'status' => DebtStatus::Paid,
        ]);

        $this->actingAs($user)
            ->delete(route('patients.destroy', $paidPatient))
            ->assertRedirect(route('patients.index'));

        $this->assertSoftDeleted('patients', ['id' => $paidPatient->id]);
    }
}

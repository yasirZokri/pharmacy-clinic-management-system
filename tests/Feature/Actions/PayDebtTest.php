<?php

namespace Tests\Feature\Actions;

use App\Actions\PayDebt;
use App\Enums\DebtStatus;
use App\Exceptions\InvalidPaymentException;
use App\Models\Debt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayDebtTest extends TestCase
{
    use RefreshDatabase;

    public function test_partial_payment_then_the_rest_updates_status_to_paid(): void
    {
        $user = User::factory()->create();
        $debt = Debt::factory()->create([
            'amount' => 100,
            'paid_amount' => 0,
            'status' => DebtStatus::Unpaid,
            'paid_at' => null,
        ]);

        $debt = (new PayDebt)->execute($debt->id, 40, $user->id);

        $this->assertSame('40.00', $debt->paid_amount);
        $this->assertSame(DebtStatus::Partial, $debt->status);
        $this->assertNull($debt->paid_at);
        $this->assertDatabaseCount('debt_payments', 1);

        $debt = (new PayDebt)->execute($debt->id, 60, $user->id);

        $this->assertSame('100.00', $debt->paid_amount);
        $this->assertSame(DebtStatus::Paid, $debt->status);
        $this->assertNotNull($debt->paid_at);
        $this->assertDatabaseCount('debt_payments', 2);
    }

    public function test_overpayment_is_rejected(): void
    {
        $user = User::factory()->create();
        $debt = Debt::factory()->create([
            'amount' => 100,
            'paid_amount' => 0,
            'status' => DebtStatus::Unpaid,
        ]);

        try {
            (new PayDebt)->execute($debt->id, 100.01, $user->id);
            $this->fail('Expected InvalidPaymentException.');
        } catch (InvalidPaymentException) {
            //
        }

        $this->assertDatabaseCount('debt_payments', 0);
        $this->assertSame('0.00', $debt->fresh()->paid_amount);
        $this->assertSame(DebtStatus::Unpaid, $debt->fresh()->status);
    }
}

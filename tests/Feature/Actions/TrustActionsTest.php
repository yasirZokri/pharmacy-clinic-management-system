<?php

namespace Tests\Feature\Actions;

use App\Actions\DepositTrust;
use App\Actions\WithdrawTrust;
use App\Enums\TrustTransactionType;
use App\Exceptions\InvalidTrustTransactionException;
use App\Models\TrustHolder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrustActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_deposits_and_withdrawals_compute_balance_from_transactions(): void
    {
        $holder = TrustHolder::factory()->create();

        $this->assertSame(0.0, $holder->balance());

        (new DepositTrust)->execute($holder->id, 100, '2026-11-28', 'Initial deposit');
        $this->assertSame(100.0, $holder->balance());

        (new DepositTrust)->execute($holder->id, 25.50, '2026-11-27', 'More cash');
        (new WithdrawTrust)->execute($holder->id, 30.25, '2026-11-26', 'Correction');

        $this->assertSame(95.25, $holder->balance());
        $this->assertSame(95.25, TrustHolder::findOrFail($holder->id)->balance());
        $this->assertDatabaseCount('trust_transactions', 3);
        $this->assertDatabaseHas('trust_transactions', [
            'trust_holder_id' => $holder->id,
            'type' => TrustTransactionType::Withdrawal->value,
            'amount' => 30.25,
            'note' => 'Correction',
        ]);
    }

    public function test_withdrawal_above_balance_is_rejected_without_recording_a_transaction(): void
    {
        $holder = TrustHolder::factory()->create();

        (new DepositTrust)->execute($holder->id, 50, '2026-11-28');

        try {
            (new WithdrawTrust)->execute($holder->id, 50.01, '2026-11-28');
            $this->fail('Expected InvalidTrustTransactionException.');
        } catch (InvalidTrustTransactionException $exception) {
            $this->assertSame('Withdrawal cannot exceed the current balance of $50.00.', $exception->getMessage());
        }

        $this->assertSame(50.0, $holder->balance());
        $this->assertDatabaseCount('trust_transactions', 1);
    }

    public function test_zero_and_negative_amounts_are_rejected(): void
    {
        $holder = TrustHolder::factory()->create();

        foreach ([0, -5] as $amount) {
            foreach ([new DepositTrust, new WithdrawTrust] as $action) {
                try {
                    $action->execute($holder->id, $amount, '2026-11-28');
                    $this->fail('Expected InvalidTrustTransactionException.');
                } catch (InvalidTrustTransactionException $exception) {
                    $this->assertSame('Amount must be greater than zero.', $exception->getMessage());
                }
            }
        }

        $this->assertSame(0.0, $holder->balance());
        $this->assertDatabaseCount('trust_transactions', 0);
    }
}

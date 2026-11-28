<?php

namespace Tests\Feature\Actions;

use App\Actions\DepositTrust;
use App\Actions\WithdrawTrust;
use App\Enums\TrustTransactionType;
use App\Exceptions\InvalidTrustTransactionException;
use App\Models\TrustHolder;
use App\Models\TrustTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TrustActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_stored_balance_matches_recalculated_balance_after_several_transactions(): void
    {
        $holder = TrustHolder::factory()->create();

        $this->assertSame(0.0, $this->refreshedBalance($holder));

        (new DepositTrust)->execute($holder->id, 100, '2026-11-28', 'Initial deposit');
        $this->assertSame(100.0, $this->refreshedBalance($holder));

        (new DepositTrust)->execute($holder->id, 25.50, '2026-11-27', 'More cash');
        (new WithdrawTrust)->execute($holder->id, 30.25, '2026-11-26', 'Correction');

        $this->assertSame(95.25, $this->refreshedBalance($holder));
        $this->assertSame(95.25, $holder->recalculateBalance());
        $this->assertDatabaseCount('trust_transactions', 3);
        $this->assertDatabaseHas('trust_transactions', [
            'trust_holder_id' => $holder->id,
            'type' => TrustTransactionType::Withdrawal->value,
            'amount' => 30.25,
            'note' => 'Correction',
        ]);
    }

    public function test_rejected_withdrawal_leaves_stored_balance_unchanged(): void
    {
        $holder = TrustHolder::factory()->create();

        (new DepositTrust)->execute($holder->id, 50, '2026-11-28');

        try {
            (new WithdrawTrust)->execute($holder->id, 50.01, '2026-11-28');
            $this->fail('Expected InvalidTrustTransactionException.');
        } catch (InvalidTrustTransactionException $exception) {
            $this->assertSame('Withdrawal cannot exceed the current balance of $50.00.', $exception->getMessage());
        }

        $this->assertSame(50.0, $this->refreshedBalance($holder));
        $this->assertSame(50.0, $holder->recalculateBalance());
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

        $this->assertSame(0.0, $this->refreshedBalance($holder));
        $this->assertDatabaseCount('trust_transactions', 0);
    }

    public function test_new_migration_backfills_stored_balance_from_existing_transactions(): void
    {
        $holder = TrustHolder::factory()->create();
        TrustTransaction::factory()->create([
            'trust_holder_id' => $holder->id,
            'type' => TrustTransactionType::Deposit,
            'amount' => 120,
        ]);
        TrustTransaction::factory()->create([
            'trust_holder_id' => $holder->id,
            'type' => TrustTransactionType::Withdrawal,
            'amount' => 20,
        ]);
        TrustTransaction::factory()->create([
            'trust_holder_id' => $holder->id,
            'type' => TrustTransactionType::Deposit,
            'amount' => 5.50,
        ]);
        $emptyHolder = TrustHolder::factory()->create();

        DB::table('trust_holders')->update(['balance' => 0]);
        $migration = require database_path('migrations/2026_11_28_124802_add_balance_to_trust_holders_table.php');
        $migration->backfill();

        $this->assertSame(105.5, $this->refreshedBalance($holder));
        $this->assertSame(105.5, $holder->recalculateBalance());
        $this->assertSame(0.0, $this->refreshedBalance($emptyHolder));
    }

    private function refreshedBalance(TrustHolder $holder): float
    {
        return round((float) $holder->refresh()->balance, 2);
    }
}

<?php

namespace App\Actions;

use App\Enums\TrustTransactionType;
use App\Exceptions\InvalidTrustTransactionException;
use App\Models\TrustHolder;
use App\Models\TrustTransaction;
use Illuminate\Support\Facades\DB;

class WithdrawTrust
{
    public function execute(
        int $holderId,
        float $amount,
        string $transactedAt,
        ?string $note = null,
    ): TrustTransaction {
        return DB::transaction(function () use ($holderId, $amount, $transactedAt, $note) {
            $holder = TrustHolder::query()->lockForUpdate()->findOrFail($holderId);

            $amount = round($amount, 2);

            if ($amount <= 0) {
                throw new InvalidTrustTransactionException('Amount must be greater than zero.');
            }

            $balance = round((float) $holder->balance, 2);

            if ($amount > $balance) {
                throw new InvalidTrustTransactionException(
                    'Withdrawal cannot exceed the current balance of $'.number_format($balance, 2).'.',
                );
            }

            $transaction = TrustTransaction::create([
                'trust_holder_id' => $holderId,
                'type' => TrustTransactionType::Withdrawal,
                'amount' => $amount,
                'transacted_at' => $transactedAt,
                'note' => $note,
            ]);

            $holder->decrement('balance', $amount);

            return $transaction;
        });
    }
}

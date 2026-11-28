<?php

namespace App\Actions;

use App\Enums\TrustTransactionType;
use App\Exceptions\InvalidTrustTransactionException;
use App\Models\TrustHolder;
use App\Models\TrustTransaction;
use Illuminate\Support\Facades\DB;

class DepositTrust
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

            $transaction = TrustTransaction::create([
                'trust_holder_id' => $holderId,
                'type' => TrustTransactionType::Deposit,
                'amount' => $amount,
                'transacted_at' => $transactedAt,
                'note' => $note,
            ]);

            $holder->increment('balance', $amount);

            return $transaction;
        });
    }
}

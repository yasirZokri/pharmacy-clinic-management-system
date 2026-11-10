<?php

namespace App\Actions;

use App\Enums\DebtStatus;
use App\Exceptions\InvalidPaymentException;
use App\Models\Debt;
use App\Models\DebtPayment;
use Illuminate\Support\Facades\DB;

class PayDebt
{
    public function execute(int $debtId, float $amount, int $userId, ?string $note = null): Debt
    {
        return DB::transaction(function () use ($debtId, $amount, $userId, $note) {
            $debt = Debt::query()->lockForUpdate()->findOrFail($debtId);

            $amount = round($amount, 2);
            $remaining = round((float) $debt->amount - (float) $debt->paid_amount, 2);

            if ($amount <= 0 || $amount > $remaining) {
                throw new InvalidPaymentException('Payment must be greater than zero and not exceed the remaining debt.');
            }

            DebtPayment::create([
                'debt_id' => $debt->id,
                'user_id' => $userId,
                'amount' => $amount,
                'paid_at' => now(),
                'note' => $note,
            ]);

            $paidAmount = round((float) $debt->paid_amount + $amount, 2);
            $newRemaining = round((float) $debt->amount - $paidAmount, 2);

            $debt->update([
                'paid_amount' => $paidAmount,
                'status' => $newRemaining > 0 ? DebtStatus::Partial : DebtStatus::Paid,
                'paid_at' => $newRemaining > 0 ? null : now(),
            ]);

            return $debt;
        });
    }
}

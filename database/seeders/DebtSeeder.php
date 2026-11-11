<?php

namespace Database\Seeders;

use App\Actions\PayDebt;
use App\Enums\DebtStatus;
use App\Models\Debt;
use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DebtSeeder extends Seeder
{
    use SeedsDemoData;

    public function run(): void
    {
        $userId = $this->userId();
        $debts = Debt::query()->orderBy('id')->get();

        foreach ($debts as $index => $debt) {
            $kind = $index % 3;

            if ($kind === 0) {
                continue;
            }

            $amount = round((float) $debt->amount, 2);
            $target = $kind === 1
                ? round($amount * fake()->randomFloat(2, 0.3, 0.7), 2)
                : $amount;

            if ($target <= 0) {
                continue;
            }

            $installments = $kind === 1
                ? fake()->numberBetween(1, 2)
                : fake()->numberBetween(2, 3);

            $remaining = $target;
            $createdAt = Carbon::parse($debt->created_at);
            $paymentDate = $createdAt->copy()->addDays(fake()->numberBetween(3, 20));
            $paymentDate = $this->clampPaymentDate($paymentDate, $createdAt);

            for ($i = 0; $i < $installments; $i++) {
                $isLast = $i === $installments - 1;
                $payment = $isLast ? $remaining : round($target / $installments, 2);

                if ($payment <= 0) {
                    break;
                }

                if ($payment > $remaining) {
                    $payment = $remaining;
                }

                $debt = (new PayDebt)->execute($debt->id, $payment, $userId);
                $paymentId = DB::table('debt_payments')
                    ->where('debt_id', $debt->id)
                    ->orderByDesc('id')
                    ->value('id');

                DB::table('debt_payments')->where('id', $paymentId)->update([
                    'paid_at' => $paymentDate,
                    'created_at' => $paymentDate,
                    'updated_at' => $paymentDate,
                ]);

                $remaining = round($remaining - $payment, 2);
                $paymentDate = $this->clampPaymentDate(
                    $paymentDate->copy()->addDays(fake()->numberBetween(1, 10)),
                    $createdAt,
                );
            }

            DB::table('debts')->where('id', $debt->id)->update([
                'paid_at' => $debt->status === DebtStatus::Paid ? $paymentDate : null,
                'updated_at' => $paymentDate,
            ]);
        }
    }
}

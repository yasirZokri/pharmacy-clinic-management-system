<?php

namespace App\Actions;

use App\Enums\DebtSource;
use App\Enums\DebtStatus;
use App\Enums\VisitStatus;
use App\Exceptions\InvalidPaymentException;
use App\Exceptions\InvalidVisitTransitionException;
use App\Models\Debt;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;

class FinishVisit
{
    public function execute(
        Visit $visit,
        string $prescription,
        float $consultationFee = 0.0,
        ?float $paidAmount = null,
    ): Visit {
        $fee = round(max(0.0, $consultationFee), 2);
        $paid = round($paidAmount ?? $fee, 2);

        if ($paid < 0 || $paid > $fee) {
            throw new InvalidPaymentException('Paid amount must be between zero and the consultation fee.');
        }

        return DB::transaction(function () use ($visit, $prescription, $fee, $paid) {
            $visit = Visit::query()->lockForUpdate()->findOrFail($visit->id);

            if ($visit->status !== VisitStatus::InProgress) {
                throw new InvalidVisitTransitionException('Only a visit in progress can be finished.');
            }

            if ($visit->doctor_id === null) {
                throw new InvalidVisitTransitionException('Start the visit before finishing it.');
            }

            $visit->update([
                'prescription_text' => $prescription,
                'consultation_fee' => $fee,
                'consultation_paid' => $paid,
                'consultation_paid_at' => $paid > 0 ? now() : null,
                'status' => VisitStatus::Finished,
            ]);

            if ($fee > $paid) {
                Debt::create([
                    'patient_id' => $visit->patient_id,
                    'visit_id' => $visit->id,
                    'source' => DebtSource::Visit,
                    'amount' => round($fee - $paid, 2),
                    'paid_amount' => 0,
                    'status' => DebtStatus::Unpaid,
                ]);
            }

            return $visit;
        });
    }
}

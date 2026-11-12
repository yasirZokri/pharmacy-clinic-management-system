<?php

namespace App\Actions;

use App\Enums\VisitStatus;
use App\Exceptions\InvalidVisitTransitionException;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;

class FinishVisit
{
    public function execute(Visit $visit, string $prescription): Visit
    {
        return DB::transaction(function () use ($visit, $prescription) {
            $visit = Visit::query()->lockForUpdate()->findOrFail($visit->id);

            if ($visit->status !== VisitStatus::InProgress) {
                throw new InvalidVisitTransitionException('Only a visit in progress can be finished.');
            }

            if ($visit->doctor_id === null) {
                throw new InvalidVisitTransitionException('Start the visit before finishing it.');
            }

            $visit->update([
                'prescription_text' => $prescription,
                'status' => VisitStatus::Finished,
            ]);

            return $visit;
        });
    }
}

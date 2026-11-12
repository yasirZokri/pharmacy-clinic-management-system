<?php

namespace App\Actions;

use App\Enums\VisitStatus;
use App\Exceptions\InvalidVisitTransitionException;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;

class StartVisit
{
    public function execute(Visit $visit, int $doctorId): Visit
    {
        return DB::transaction(function () use ($visit, $doctorId) {
            $visit = Visit::query()->lockForUpdate()->findOrFail($visit->id);

            if ($visit->status !== VisitStatus::InProgress) {
                throw new InvalidVisitTransitionException('Only a waiting visit can be started.');
            }

            if ($visit->doctor_id !== null) {
                throw new InvalidVisitTransitionException('This visit has already been started.');
            }

            $hasActiveVisit = Visit::query()
                ->where('doctor_id', $doctorId)
                ->where('status', VisitStatus::InProgress)
                ->whereDate('visit_date', today())
                ->exists();

            if ($hasActiveVisit) {
                throw new InvalidVisitTransitionException('Finish the current visit before starting another one.');
            }

            $visit->update(['doctor_id' => $doctorId]);

            return $visit;
        });
    }
}

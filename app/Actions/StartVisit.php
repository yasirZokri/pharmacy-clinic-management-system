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
                ->where('status', VisitStatus::InProgress)
                ->whereNotNull('doctor_id')
                ->exists();

            if ($hasActiveVisit) {
                throw new InvalidVisitTransitionException('Another visit is already in progress. Finish it before starting a new one.');
            }

            $visit->update(['doctor_id' => $doctorId]);

            return $visit;
        });
    }
}

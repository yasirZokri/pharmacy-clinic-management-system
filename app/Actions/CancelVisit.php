<?php

namespace App\Actions;

use App\Enums\VisitStatus;
use App\Exceptions\InvalidVisitTransitionException;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;

class CancelVisit
{
    public function execute(Visit $visit): void
    {
        DB::transaction(function () use ($visit) {
            $visit = Visit::query()->lockForUpdate()->findOrFail($visit->id);

            if ($visit->status !== VisitStatus::InProgress || $visit->doctor_id !== null) {
                throw new InvalidVisitTransitionException('Only a waiting visit can be cancelled.');
            }

            if ($visit->sales()->exists()) {
                throw new InvalidVisitTransitionException('This visit already has sales and cannot be cancelled.');
            }

            $visit->delete();
        });
    }
}

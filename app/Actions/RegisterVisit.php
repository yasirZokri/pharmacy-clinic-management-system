<?php

namespace App\Actions;

use App\Enums\VisitStatus;
use App\Models\Patient;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;

class RegisterVisit
{
    /**
     * @param  array{patient_id?: int|null, patient_name?: string|null, patient_phone?: string|null, patient_age?: int|null, complaint?: string|null}  $data
     */
    public function execute(array $data): Visit
    {
        return DB::transaction(function () use ($data) {
            $patient = isset($data['patient_id'])
                ? Patient::query()->findOrFail($data['patient_id'])
                : Patient::create([
                    'name' => $data['patient_name'],
                    'phone' => $data['patient_phone'] ?? null,
                    'age' => $data['patient_age'] ?? null,
                ]);

            return Visit::create([
                'patient_id' => $patient->id,
                'doctor_id' => null,
                'visit_date' => today(),
                'status' => VisitStatus::InProgress,
                'complaint' => $data['complaint'] ?? null,
            ]);
        });
    }
}

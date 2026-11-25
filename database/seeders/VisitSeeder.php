<?php

namespace Database\Seeders;

use App\Enums\VisitStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VisitSeeder extends Seeder
{
    public function run(): void
    {
        $patientIds = DB::table('patients')->whereNull('deleted_at')->pluck('id')->all();
        $complaints = ['Headache', 'Fever and chills', 'Dry cough', 'Abdominal pain', 'Joint pain', 'Skin rash'];
        $diagnoses = ['Malaria', 'Upper respiratory tract infection', 'Gastroenteritis', 'Allergic rhinitis'];

        $rows = [];

        foreach (range(0, 7) as $index) {
            $status = $index < 2 ? VisitStatus::Waiting : VisitStatus::Finished;
            $visitDate = $index < 2 ? today() : today()->subDays($index * 3);
            $createdAt = $visitDate->copy()->setTime(9 + $index % 8, 0);

            $rows[] = [
                'patient_id' => $patientIds[$index % count($patientIds)],
                'doctor_id' => null,
                'visit_date' => $visitDate->toDateString(),
                'status' => $status->value,
                'complaint' => $complaints[$index % count($complaints)],
                'diagnosis' => $status === VisitStatus::Finished ? $diagnoses[$index % count($diagnoses)] : null,
                'prescription_text' => $status === VisitStatus::Finished
                    ? 'Paracetamol 500mg, one tablet three times daily for three days.'
                    : null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];
        }

        DB::table('visits')->insert($rows);
    }
}

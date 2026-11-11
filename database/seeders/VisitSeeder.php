<?php

namespace Database\Seeders;

use App\Enums\VisitStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class VisitSeeder extends Seeder
{
    public function run(): void
    {
        $patientIds = DB::table('patients')->whereNull('deleted_at')->pluck('id')->all();

        $complaints = [
            'Headache for three days',
            'Fever and chills',
            'Dry cough and sore throat',
            'Abdominal pain',
            'Diarrhoea and vomiting',
            'Lower back pain',
            'Joint pain and stiffness',
            'Skin rash and itching',
            'Ear pain',
            'Red eye with discharge',
            'Hypertension follow-up',
            'Diabetes follow-up',
            'Antenatal check-up',
            'Wound dressing',
            'Allergic reaction',
            'Chest pain',
            'Shortness of breath',
            'Urinary symptoms',
            'Dizziness',
            'General weakness',
        ];

        $diagnoses = [
            'Malaria',
            'Upper respiratory tract infection',
            'Typhoid fever',
            'Gastroenteritis',
            'Hypertension',
            'Type 2 diabetes mellitus',
            'Urinary tract infection',
            'Skin infection',
            'Allergic rhinitis',
            'Iron deficiency anaemia',
            'Peptic ulcer disease',
            'Pneumonia',
            'Otitis media',
            'Conjunctivitis',
            'Musculoskeletal pain',
        ];

        $prescriptions = [
            'Paracetamol 500mg, 1 tablet three times daily for 3 days.',
            'Amoxicillin 500mg, 1 capsule three times daily for 5 days.',
            'Ibuprofen 400mg, 1 tablet twice daily after food for 3 days.',
            'Omeprazole 20mg, 1 capsule daily before breakfast for 14 days.',
            'Metformin 500mg, 1 tablet twice daily with meals.',
            'Amlodipine 5mg, 1 tablet daily.',
            'Cetirizine 10mg, 1 tablet at night for 5 days.',
            'ORS sachets, dissolve one in 1 litre of clean water.',
            'Ferrous sulfate 200mg, 1 tablet daily for 30 days.',
            'Salbutamol inhaler, 2 puffs when needed.',
        ];

        $rows = [];

        for ($index = 0; $index < 6; $index++) {
            $patientId = fake()->randomElement($patientIds);
            $createdAt = now()->subMinutes(fake()->numberBetween(15, 180));

            $rows[] = $this->row(
                $patientId,
                today(),
                VisitStatus::InProgress,
                fake()->randomElement($complaints),
                null,
                null,
                $createdAt,
            );
        }

        for ($index = 6; $index < 120; $index++) {
            $patientId = fake()->randomElement($patientIds);
            $visitDate = today()->subDays(fake()->numberBetween(1, 90));
            $createdAt = $visitDate->copy()->setTime(
                fake()->numberBetween(8, 18),
                fake()->numberBetween(0, 59),
            );

            $status = $index % 19 === 0 ? VisitStatus::InProgress : VisitStatus::Finished;
            $isFinished = $status === VisitStatus::Finished;

            $rows[] = $this->row(
                $patientId,
                $visitDate,
                $status,
                fake()->randomElement($complaints),
                $isFinished ? fake()->randomElement($diagnoses) : null,
                $isFinished ? fake()->randomElement($prescriptions) : null,
                $createdAt,
            );
        }

        foreach (array_chunk($rows, 50) as $chunk) {
            DB::table('visits')->insert($chunk);
        }
    }

    private function row(
        int $patientId,
        Carbon $visitDate,
        VisitStatus $status,
        string $complaint,
        ?string $diagnosis,
        ?string $prescription,
        Carbon $createdAt,
    ): array {
        return [
            'patient_id' => $patientId,
            'doctor_id' => null,
            'visit_date' => $visitDate->toDateString(),
            'status' => $status->value,
            'complaint' => $complaint,
            'diagnosis' => $diagnosis,
            'prescription_text' => $prescription,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];
    }
}

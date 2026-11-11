<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PatientSeeder extends Seeder
{
    public function run(): void
    {
        $firstNames = [
            'Abdirahman', 'Mohamed', 'Ahmed', 'Hassan', 'Hussein', 'Ali', 'Omar', 'Yusuf',
            'Ibrahim', 'Abdullahi', 'Fatima', 'Aisha', 'Halima', 'Hodan', 'Amina',
            'Fadumo', 'Maryan', 'Sahra', 'Khadija', 'Deqa',
        ];

        $lastNames = [
            'Mohamed', 'Ahmed', 'Ali', 'Hassan', 'Hussein', 'Farah', 'Warsame', 'Abdi',
            'Nur', 'Osman', 'Jama', 'Sheikh', 'Yusuf', 'Ibrahim', 'Omar',
            'Abdullahi', 'Mohamud', 'Diriye', 'Elmi', 'Gedi',
        ];

        $allergies = [
            'Penicillin', 'Sulfa drugs', 'Aspirin', 'Dust', 'Pollen', 'Lactose', 'Peanuts',
        ];

        $prefixes = ['61', '62', '63', '65', '66', '67', '68', '69'];

        $rows = [];

        for ($index = 0; $index < 100; $index++) {
            $createdAt = now()->subDays(fake()->numberBetween(1, 90))
                ->setTime(fake()->numberBetween(8, 20), fake()->numberBetween(0, 59));

            $deletedAt = null;

            if ($index % 20 === 0) {
                $deletedAt = $createdAt->copy()->addDays(fake()->numberBetween(5, 25));

                if ($deletedAt->gt(now())) {
                    $deletedAt = now()->subDays(2);
                }
            }

            $rows[] = [
                'name' => $firstNames[$index % 20].' '.$lastNames[($index + intdiv($index, 20)) % 20],
                'phone' => '+252'.fake()->randomElement($prefixes).fake()->numerify('#######'),
                'age' => $index % 10 === 0 ? null : fake()->numberBetween(1, 90),
                'allergies' => $index % 5 === 0 ? fake()->randomElement($allergies) : null,
                'deleted_at' => $deletedAt,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];
        }

        foreach (array_chunk($rows, 50) as $chunk) {
            DB::table('patients')->insert($chunk);
        }
    }
}

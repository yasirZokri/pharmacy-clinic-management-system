<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PatientSeeder extends Seeder
{
    public function run(): void
    {
        $firstNames = [
            'Abdirahman', 'Mohamed', 'Ahmed', 'Hassan', 'Hussein', 'Ali', 'Omar',
            'Fatima', 'Aisha', 'Halima', 'Amina', 'Maryan', 'Sahra', 'Khadija', 'Deqa',
        ];
        $lastNames = [
            'Mohamed', 'Ahmed', 'Ali', 'Hassan', 'Farah', 'Warsame', 'Abdi',
            'Nur', 'Osman', 'Jama', 'Yusuf', 'Ibrahim', 'Omar', 'Elmi', 'Gedi',
        ];
        $allergies = ['Penicillin', 'Sulfa drugs', 'Aspirin', 'Dust', 'Pollen', 'Lactose'];

        $rows = [];

        foreach ($firstNames as $index => $firstName) {
            $createdAt = now()->subDays(fake()->numberBetween(1, 60))
                ->setTime(fake()->numberBetween(8, 18), fake()->numberBetween(0, 59));

            $rows[] = [
                'name' => $firstName.' '.$lastNames[$index],
                'phone' => '+252'.fake()->randomElement(['61', '62', '65', '66']).fake()->numerify('#######'),
                'age' => $index % 6 === 0 ? null : fake()->numberBetween(2, 80),
                'allergies' => $index % 4 === 0 ? fake()->randomElement($allergies) : null,
                'deleted_at' => $index % 15 === 0 ? now()->subDay() : null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];
        }

        DB::table('patients')->insert($rows);
    }
}

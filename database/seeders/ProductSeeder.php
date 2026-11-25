<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    private const NAMES = [
        'Paracetamol 500mg Tablets',
        'Paracetamol 250mg Syrup',
        'Amoxicillin 250mg Capsules',
        'Amoxicillin 500mg Capsules',
        'Amoxicillin 125mg Syrup',
        'Ibuprofen 400mg Tablets',
        'Ibuprofen 200mg Tablets',
        'Ibuprofen 100mg/5ml Syrup',
        'Cetirizine 10mg Tablets',
        'Loratadine 10mg Tablets',
        'Omeprazole 20mg Capsules',
        'Omeprazole 40mg Capsules',
        'Ranitidine 150mg Tablets',
        'Metformin 500mg Tablets',
        'Metformin 850mg Tablets',
        'Glibenclamide 5mg Tablets',
        'Amlodipine 5mg Tablets',
        'Amlodipine 10mg Tablets',
        'Losartan 50mg Tablets',
        'Lisinopril 10mg Tablets',
        'Atorvastatin 20mg Tablets',
        'Simvastatin 20mg Tablets',
        'Aspirin 75mg Tablets',
        'Clopidogrel 75mg Tablets',
        'Warfarin 5mg Tablets',
        'Furosemide 40mg Tablets',
        'Hydrochlorothiazide 25mg Tablets',
        'Salbutamol Inhaler 100mcg',
        'Prednisolone 5mg Tablets',
        'ORS Sachets',
    ];

    public function run(): void
    {
        $rows = [];

        foreach (self::NAMES as $index => $name) {
            $mode = $index % 3;
            $hasStrip = $mode === 0;
            $packOnly = $mode === 2 && $index % 6 === 2;

            $unitsPerPack = $hasStrip ? 20 : fake()->randomElement([10, 20, 30]);
            $unitsPerStrip = $hasStrip ? intdiv($unitsPerPack, 2) : null;

            $unitPrice = $packOnly ? null : $this->price(0.35, 1.95);
            $stripPrice = $hasStrip ? $this->price(3.15, 8.75) : null;
            $packPrice = $mode === 2 && ! $packOnly ? null : $this->price(11.25, 24.95);

            if ($unitPrice !== null && $packPrice !== null && $packPrice === round($unitPrice * $unitsPerPack, 2)) {
                $packPrice = round($packPrice + 0.37, 2);
            }

            if ($stripPrice !== null && $unitPrice !== null && $stripPrice === round($unitPrice * $unitsPerStrip, 2)) {
                $stripPrice = round($stripPrice + 0.23, 2);
            }

            $rows[] = [
                'name' => $name,
                'units_per_pack' => $unitsPerPack,
                'units_per_strip' => $unitsPerStrip,
                'unit_price' => $unitPrice,
                'strip_price' => $stripPrice,
                'pack_price' => $packPrice,
                'reorder_level' => $index % 7 === 0 ? $unitsPerPack * 2 : fake()->numberBetween(5, 40),
                'is_active' => true,
                'created_at' => now()->subDays(60 + $index),
                'updated_at' => now()->subDays(60 + $index),
            ];
        }

        foreach (array_chunk($rows, 15) as $chunk) {
            DB::table('products')->insert($chunk);
        }
    }

    private function price(float $min, float $max): float
    {
        return round(fake()->randomFloat(2, $min, $max), 2);
    }
}

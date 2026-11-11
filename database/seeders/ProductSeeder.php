<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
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
            'Beclomethasone Inhaler 250mcg',
            'Prednisolone 5mg Tablets',
            'Dexamethasone 4mg Tablets',
            'Cefixime 200mg Tablets',
            'Azithromycin 500mg Tablets',
            'Clarithromycin 500mg Tablets',
            'Doxycycline 100mg Capsules',
            'Ciprofloxacin 500mg Tablets',
            'Levofloxacin 500mg Tablets',
            'Metronidazole 400mg Tablets',
            'Tinidazole 500mg Tablets',
            'Fluconazole 150mg Capsules',
            'Ketoconazole 200mg Tablets',
            'Acyclovir 400mg Tablets',
            'Albendazole 400mg Tablets',
            'Mebendazole 100mg Tablets',
            'Praziquantel 600mg Tablets',
            'Artemether/Lumefantrine 20/120mg Tablets',
            'Chloroquine 150mg Tablets',
            'Quinine 300mg Tablets',
            'ORS Sachets',
            'Zinc Sulfate 20mg Tablets',
            'Vitamin C 500mg Tablets',
            'Vitamin B Complex Tablets',
            'Vitamin D3 1000IU Capsules',
            'Folic Acid 5mg Tablets',
            'Ferrous Sulfate 200mg Tablets',
            'Calcium Carbonate 500mg Tablets',
            'Multivitamin Syrup',
            'Iron Syrup',
            'Paracetamol Suppositories 125mg',
            'Diclofenac 50mg Tablets',
            'Diclofenac Gel 1%',
            'Ibuprofen Gel 5%',
            'Ketoprofen Gel 2.5%',
            'Hydrocortisone Cream 1%',
            'Betamethasone Cream 0.1%',
            'Clotrimazole Cream 1%',
            'Miconazole Cream 2%',
            'Gentamicin Cream 0.1%',
            'Fusidic Acid Cream 2%',
            'Calamine Lotion',
            'Benzyl Benzoate Lotion 25%',
            'Permethrin Cream 5%',
            'Chlorhexidine Solution 4%',
            'Povidone Iodine Solution 10%',
            'Hydrogen Peroxide Solution 3%',
            'Normal Saline 0.9% 500ml',
            "Ringer's Lactate 500ml",
            'Glucose 5% 500ml',
            'Dextrose 50% 20ml',
            'Adrenaline Injection 1mg/ml',
            'Atropine Injection 0.6mg/ml',
            'Diazepam Injection 5mg/ml',
            'Tramadol 50mg Capsules',
            'Codeine 30mg Tablets',
            'Morphine 10mg/ml Injection',
            'Naloxone Injection 0.4mg/ml',
            'Insulin Regular 100IU/ml',
            'Insulin Mixture 30/70',
            'Enalapril 10mg Tablets',
            'Nifedipine 20mg Tablets',
            'Methyldopa 250mg Tablets',
            'Hydralazine 25mg Tablets',
            'Spironolactone 25mg Tablets',
            'Digoxin 0.25mg Tablets',
            'Isosorbide Dinitrate 5mg Tablets',
            'Nitroglycerin 0.5mg Sublingual',
            'Sertraline 50mg Tablets',
            'Amitriptyline 25mg Tablets',
            'Carbamazepine 200mg Tablets',
            'Phenytoin 100mg Tablets',
        ];

        $rows = [];

        foreach ($names as $index => $name) {
            $isLiquid = preg_match('/Syrup|Cream|Gel|Lotion|Inhaler|Injection|Solution|Suppositories|Sachets|500ml|20ml/', $name) === 1;
            $isMultiUnit = preg_match('/Injection|Suppositories|Sachets/', $name) === 1;

            $unitsPerPack = $isLiquid
                ? ($isMultiUnit ? fake()->randomElement([5, 10, 30]) : 1)
                : fake()->randomElement([10, 20, 30, 50, 100]);

            $unitBase = fake()->randomFloat(2, 0.10, 2.50);
            $packBase = $unitsPerPack > 1
                ? round($unitBase * $unitsPerPack * fake()->randomFloat(2, 0.80, 0.95), 2)
                : round($unitBase * fake()->randomFloat(2, 1.5, 3.0), 2);

            $priceMode = $index % 4;

            $packPrice = $priceMode === 1 ? null : max(0.50, $packBase);
            $unitPrice = $priceMode === 2 ? null : max(0.05, $unitBase);

            if ($priceMode === 3 && $unitsPerPack > 1) {
                $unitPrice = round(($packBase / $unitsPerPack) * 1.15, 2);
            }

            $reorderLevel = $unitsPerPack > 1
                ? fake()->numberBetween(10, max(20, $unitsPerPack))
                : fake()->numberBetween(3, 10);

            if ($index % 11 === 0) {
                $reorderLevel = fake()->numberBetween(40, 80);
            }

            $isActive = $index % 12 !== 0;
            $deletedAt = null;

            if ($index >= 96) {
                $isActive = false;
                $deletedAt = now()->subDays(fake()->numberBetween(5, 30));
            }

            if ($index % 13 === 0 || $index % 11 === 0) {
                $isActive = true;
            }

            $createdAt = now()->subDays(fake()->numberBetween(60, 90))
                ->setTime(fake()->numberBetween(8, 17), fake()->numberBetween(0, 59));

            $rows[] = [
                'name' => $name,
                'units_per_pack' => $unitsPerPack,
                'pack_price' => $packPrice,
                'unit_price' => $unitPrice,
                'reorder_level' => $reorderLevel,
                'is_active' => $isActive,
                'deleted_at' => $deletedAt,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];
        }

        foreach (array_chunk($rows, 50) as $chunk) {
            DB::table('products')->insert($chunk);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('testing') && ! app()->runningUnitTests()) {
            throw new \RuntimeException('DemoDataSeeder cannot run in the testing environment.');
        }

        if (User::query()->doesntExist()) {
            throw new \RuntimeException('No user exists. Create one with "php artisan app:create-user" and run the seeder again.');
        }

        fake()->seed(20261125);

        DB::transaction(function () {
            $this->clearOldDemoData();

            $this->call([
                ProductSeeder::class,
                BatchSeeder::class,
                PatientSeeder::class,
                VisitSeeder::class,
                SaleSeeder::class,
                DebtSeeder::class,
            ]);
        });

        $this->command?->info('Demo data seeded successfully.');
    }

    private function clearOldDemoData(): void
    {
        foreach ([
            'debt_payments',
            'debts',
            'stock_movements',
            'sale_items',
            'sales',
            'visits',
            'batches',
            'patients',
            'products',
        ] as $table) {
            DB::table($table)->delete();
        }
    }
}

<?php

namespace Tests\Feature\Demo;

use App\Models\Batch;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_fills_business_tables_without_touching_users(): void
    {
        $user = User::factory()->create();
        $usersBefore = User::query()->count();

        $this->seed(DemoDataSeeder::class);

        $this->assertSame($usersBefore, User::query()->count());
        $this->assertSame(1, User::query()->whereKey($user->id)->count());

        $minimums = [
            'products' => 100,
            'batches' => 200,
            'patients' => 100,
            'visits' => 120,
            'sales' => 100,
            'sale_items' => 150,
            'debts' => 30,
            'debt_payments' => 40,
        ];

        foreach ($minimums as $table => $minimum) {
            $this->assertGreaterThanOrEqual(
                $minimum,
                DB::table($table)->count(),
                "Expected at least {$minimum} rows in {$table}.",
            );
        }

        $this->assertSame(0, Batch::query()->where('quantity_remaining', '<', 0)->count());
        $this->assertSame(0, Batch::query()->whereColumn('quantity_remaining', '>', 'quantity_received')->count());

        $movementTotals = DB::table('stock_movements')
            ->selectRaw('batch_id, SUM(quantity) as total')
            ->groupBy('batch_id')
            ->pluck('total', 'batch_id');

        $batches = Batch::query()->get(['id', 'quantity_remaining']);

        $this->assertTrue($batches->isNotEmpty());

        foreach ($batches as $batch) {
            $this->assertSame(
                (int) $batch->quantity_remaining,
                (int) ($movementTotals[$batch->id] ?? 0),
                "Stock movements do not match batch {$batch->id}.",
            );
        }

        $received = DB::table('stock_movements')->where('type', 'received')->count();
        $dispensed = DB::table('stock_movements')->where('type', 'dispensed')->count();
        $writeOffs = DB::table('stock_movements')->whereIn('type', ['damaged', 'expired', 'adjustment'])->count();

        $this->assertSame(DB::table('batches')->count(), $received);
        $this->assertSame(DB::table('sale_items')->count(), $dispensed);
        $this->assertGreaterThan(0, $writeOffs);
    }
}

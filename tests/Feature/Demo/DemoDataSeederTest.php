<?php

namespace Tests\Feature\Demo;

use App\Models\Batch;
use App\Models\Product;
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
            'products' => 30,
            'batches' => 30,
            'patients' => 15,
            'visits' => 8,
            'sales' => 6,
            'sale_items' => 8,
            'debts' => 2,
            'debt_payments' => 1,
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

    public function test_demo_products_have_independent_prices_and_sales_use_all_three_types(): void
    {
        User::factory()->create();

        $this->seed(DemoDataSeeder::class);

        $products = Product::query()->orderBy('id')->get();

        $this->assertCount(30, $products);
        $this->assertSame(10, $products->filter(
            fn (Product $product) => $product->unit_price !== null
                && $product->strip_price !== null
                && $product->pack_price !== null,
        )->count());
        $this->assertSame(10, $products->filter(
            fn (Product $product) => $product->unit_price !== null
                && $product->strip_price === null
                && $product->pack_price !== null,
        )->count());
        $this->assertSame(5, $products->filter(
            fn (Product $product) => $product->unit_price === null && $product->pack_price !== null,
        )->count());
        $this->assertSame(5, $products->filter(
            fn (Product $product) => $product->unit_price !== null && $product->pack_price === null,
        )->count());

        foreach ($products as $product) {
            if ($product->strip_price === null) {
                continue;
            }

            $this->assertNotNull($product->units_per_strip);
            $this->assertSame(0, $product->units_per_pack % $product->units_per_strip);
            $this->assertNotSame(round((float) $product->unit_price * $product->units_per_strip, 2), round((float) $product->strip_price, 2));
            $this->assertNotSame(round((float) $product->unit_price * $product->units_per_pack, 2), round((float) $product->pack_price, 2));
        }

        $this->assertSame(
            ['pack', 'strip', 'unit'],
            DB::table('sale_items')->distinct()->orderBy('unit_type')->pluck('unit_type')->all(),
        );
    }

    public function test_demo_seeder_replaces_old_demo_data_and_keeps_users(): void
    {
        $user = User::factory()->create();

        $this->seed(DemoDataSeeder::class);

        $counts = collect([
            'products', 'batches', 'patients', 'visits', 'sales', 'sale_items', 'debts', 'debt_payments', 'stock_movements',
        ])->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()]);

        $this->seed(DemoDataSeeder::class);

        foreach ($counts as $table => $count) {
            $this->assertSame($count, DB::table($table)->count(), "{$table} was not replaced cleanly.");
        }

        $this->assertSame(1, User::query()->whereKey($user->id)->count());
    }
}

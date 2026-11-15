<?php

namespace Tests\Feature\Dashboard;

use App\Enums\VisitStatus;
use App\Models\Batch;
use App\Models\Patient;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_todays_sales_total_and_count_exclude_other_days(): void
    {
        $patient = Patient::factory()->create();
        $user = User::factory()->create();

        Sale::factory()->create([
            'patient_id' => $patient->id,
            'user_id' => $user->id,
            'total_amount' => 120.50,
            'paid_amount' => 120.50,
            'sold_at' => today()->setTime(9, 30),
        ]);

        Sale::factory()->create([
            'patient_id' => $patient->id,
            'user_id' => $user->id,
            'total_amount' => 79.50,
            'paid_amount' => 79.50,
            'sold_at' => today()->setTime(17, 15),
        ]);

        Sale::factory()->create([
            'patient_id' => $patient->id,
            'user_id' => $user->id,
            'total_amount' => 500,
            'paid_amount' => 500,
            'sold_at' => today()->subDay()->setTime(12, 0),
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $stats = $response->viewData('stats');

        $this->assertSame(200.0, $stats['sales_total']);
        $this->assertSame(2, $stats['sales_count']);
    }

    public function test_waiting_card_counts_only_todays_unassigned_in_progress_visits(): void
    {
        $user = User::factory()->create();
        $doctor = User::factory()->create();

        Visit::factory()->create([
            'doctor_id' => null,
            'visit_date' => today()->toDateString(),
            'status' => VisitStatus::InProgress,
        ]);

        Visit::factory()->create([
            'doctor_id' => $doctor->id,
            'visit_date' => today()->toDateString(),
            'status' => VisitStatus::InProgress,
        ]);

        Visit::factory()->create([
            'doctor_id' => null,
            'visit_date' => today()->toDateString(),
            'status' => VisitStatus::Finished,
        ]);

        Visit::factory()->create([
            'doctor_id' => null,
            'visit_date' => today()->subDay()->toDateString(),
            'status' => VisitStatus::InProgress,
        ]);

        $stats = $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->viewData('stats');

        $this->assertSame(1, $stats['waiting']);
        $this->assertSame(1, $stats['in_progress']);
    }

    public function test_stock_cards_match_the_existing_scopes(): void
    {
        $user = User::factory()->create();

        $low = Product::factory()->create(['reorder_level' => 50]);
        $this->batch($low, 10, today()->addYear()->toDateString());

        $empty = Product::factory()->create(['reorder_level' => 10]);

        $healthy = Product::factory()->create(['reorder_level' => 5]);
        $this->batch($healthy, 100, today()->addYear()->toDateString());

        $nearExpiry = Product::factory()->create(['reorder_level' => 1]);
        $this->batch($nearExpiry, 20, today()->addDays(30)->toDateString());
        $this->batch($nearExpiry, 100, today()->addYear()->toDateString());

        $expired = Product::factory()->create(['reorder_level' => 1]);
        $this->batch($expired, 100, today()->addYear()->toDateString());
        $this->batch($expired, 20, today()->subDays(5)->toDateString());

        $stats = $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->viewData('stats');

        $this->assertSame(2, $stats['low_stock']);
        $this->assertSame(1, $stats['near_expiry']);
        $this->assertSame(1, $stats['expired']);
    }

    public function test_attention_lists_are_limited_to_five_rows_and_ordered(): void
    {
        $user = User::factory()->create();

        foreach ([5, 4, 3, 2, 1, 0] as $quantity) {
            $product = Product::factory()->create([
                'name' => "Low stock {$quantity}",
                'reorder_level' => 10,
            ]);

            if ($quantity > 0) {
                $this->batch($product, $quantity, today()->addYear()->toDateString());
            }
        }

        $nearExpiryDates = [];

        foreach ([10, 20, 30, 40, 50, 60] as $days) {
            $product = Product::factory()->create(['reorder_level' => 1]);
            $expiry = today()->addDays($days)->toDateString();
            $this->batch($product, 100, $expiry);
            $nearExpiryDates[] = $expiry;
        }

        $expiredDates = [];

        foreach ([-60, -50, -40, -30, -20, -10] as $days) {
            $product = Product::factory()->create(['reorder_level' => 1]);
            $this->batch($product, 100, today()->addYear()->toDateString());
            $expiry = today()->addDays($days)->toDateString();
            $this->batch($product, 100, $expiry);
            $expiredDates[] = $expiry;
        }

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $lowStock = $response->viewData('lowStock');
        $nearExpiryBatches = $response->viewData('nearExpiryBatches');
        $expiredBatches = $response->viewData('expiredBatches');

        $this->assertCount(5, $lowStock);
        $this->assertSame([0, 1, 2, 3, 4], $lowStock->pluck('current_stock')->map(fn ($value) => (int) $value)->all());

        $this->assertCount(5, $nearExpiryBatches);
        $this->assertSame(
            array_slice($nearExpiryDates, 0, 5),
            $nearExpiryBatches->pluck('expiry_date')->map->toDateString()->all(),
        );

        $this->assertCount(5, $expiredBatches);
        $this->assertSame(
            array_slice($expiredDates, 0, 5),
            $expiredBatches->pluck('expiry_date')->map->toDateString()->all(),
        );
    }

    public function test_dashboard_requires_login_and_shows_empty_states_without_data(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $stats = $response->viewData('stats');

        $this->assertSame(0.0, $stats['sales_total']);
        $this->assertSame(0, $stats['sales_count']);
        $this->assertSame(0, $stats['waiting']);
        $this->assertSame(0, $stats['low_stock']);
        $this->assertSame(0, $stats['near_expiry']);
        $this->assertSame(0, $stats['expired']);

        $response->assertSee('Nothing needs attention');
    }

    private function batch(Product $product, int $quantity, string $expiryDate): Batch
    {
        return Batch::factory()->create([
            'product_id' => $product->id,
            'expiry_date' => $expiryDate,
            'quantity_received' => $quantity,
            'quantity_remaining' => $quantity,
        ]);
    }
}

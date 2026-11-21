<?php

namespace Tests\Feature\Dashboard;

use App\Enums\VisitStatus;
use App\Models\Batch;
use App\Models\Debt;
use App\Models\DebtPayment;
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
        $user = User::factory()->admin()->create();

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

    public function test_waiting_and_visits_today_count_only_todays_visits(): void
    {
        $user = User::factory()->admin()->create();
        $doctor = User::factory()->create();

        Visit::factory()->create([
            'doctor_id' => null,
            'visit_date' => today()->toDateString(),
            'status' => VisitStatus::Waiting,
        ]);

        Visit::factory()->create([
            'doctor_id' => null,
            'visit_date' => today()->toDateString(),
            'status' => VisitStatus::Waiting,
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
            'status' => VisitStatus::Waiting,
        ]);

        $stats = $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->viewData('stats');

        $this->assertSame(4, $stats['visits_today']);
        $this->assertSame(2, $stats['waiting']);
        $this->assertSame(1, $stats['in_progress']);
    }

    public function test_stock_cards_match_the_existing_scopes(): void
    {
        $user = User::factory()->admin()->create();

        $low = Product::factory()->create(['reorder_level' => 50]);
        $this->batch($low, 10, today()->addYear()->toDateString());

        Product::factory()->create(['reorder_level' => 10]);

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

    public function test_income_cards_count_only_money_received_today(): void
    {
        $user = User::factory()->admin()->create();
        $patient = Patient::factory()->create();
        $debt = Debt::factory()->create(['patient_id' => $patient->id, 'amount' => 100, 'paid_amount' => 15]);

        Sale::factory()->create([
            'user_id' => $user->id,
            'total_amount' => 100,
            'paid_amount' => 40,
            'sold_at' => today()->setTime(10, 0),
        ]);

        Sale::factory()->create([
            'user_id' => $user->id,
            'total_amount' => 500,
            'paid_amount' => 500,
            'sold_at' => today()->subDay()->setTime(10, 0),
        ]);

        Visit::factory()->create([
            'patient_id' => $patient->id,
            'doctor_id' => $user->id,
            'visit_date' => today()->toDateString(),
            'status' => VisitStatus::Finished,
            'consultation_fee' => 50,
            'consultation_paid' => 30,
            'consultation_paid_at' => today(),
        ]);

        Visit::factory()->create([
            'patient_id' => $patient->id,
            'doctor_id' => $user->id,
            'visit_date' => today()->toDateString(),
            'status' => VisitStatus::InProgress,
            'consultation_fee' => 50,
            'consultation_paid' => 50,
        ]);

        Visit::factory()->create([
            'patient_id' => $patient->id,
            'doctor_id' => $user->id,
            'visit_date' => today()->subDay()->toDateString(),
            'status' => VisitStatus::Finished,
            'consultation_fee' => 80,
            'consultation_paid' => 80,
            'consultation_paid_at' => today()->subDay(),
        ]);

        DebtPayment::factory()->create([
            'debt_id' => $debt->id,
            'user_id' => $user->id,
            'amount' => 15,
            'paid_at' => today()->setTime(11, 0),
        ]);

        DebtPayment::factory()->create([
            'debt_id' => $debt->id,
            'user_id' => $user->id,
            'amount' => 50,
            'paid_at' => today()->subDay()->setTime(11, 0),
        ]);

        $stats = $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->viewData('stats');

        $this->assertSame(40.0, $stats['sales_total']);
        $this->assertSame(1, $stats['sales_count']);
        $this->assertSame(30.0, $stats['consultation_income']);
        $this->assertSame(15.0, $stats['debt_payments_received']);
    }

    public function test_dashboard_requires_login_and_shows_zero_values_without_data(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $user = User::factory()->admin()->create();

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $stats = $response->viewData('stats');

        $this->assertSame(0.0, $stats['sales_total']);
        $this->assertSame(0, $stats['sales_count']);
        $this->assertSame(0.0, $stats['consultation_income']);
        $this->assertSame(0.0, $stats['debt_payments_received']);
        $this->assertSame(0, $stats['visits_today']);
        $this->assertSame(0, $stats['waiting']);
        $this->assertSame(0, $stats['in_progress']);
        $this->assertSame(0, $stats['low_stock']);
        $this->assertSame(0, $stats['near_expiry']);
        $this->assertSame(0, $stats['expired']);
    }

    public function test_a_visit_registered_yesterday_but_paid_today_counts_as_today_income(): void
    {
        $user = User::factory()->admin()->create();
        $visit = Visit::factory()->create([
            'doctor_id' => $user->id,
            'visit_date' => today()->subDay(),
            'status' => VisitStatus::InProgress,
        ]);

        $this->actingAs($user)->post(route('visits.finish', $visit), [
            'prescription_text' => 'Rest and fluids.',
            'payment_status' => 'paid',
            'consultation_fee' => 25,
            'paid_now' => 0,
        ])->assertRedirect(route('doctor.index'));

        $stats = $this->get(route('dashboard'))->viewData('stats');

        $this->assertSame(25.0, $stats['consultation_income']);
        $this->assertSame(0, $stats['visits_today']);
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

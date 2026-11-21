<?php

namespace Tests\Feature\Dashboard;

use App\Enums\DebtSource;
use App\Enums\VisitStatus;
use App\Models\Batch;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Patient;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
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

        $yesterday = today()->copy()->subDay();

        $this->assertSame(85.0, $stats['income_today']['total']);
        $this->assertSame(40.0, $stats['income_today']['sales']);
        $this->assertSame(30.0, $stats['income_today']['consultations']);
        $this->assertSame(15.0, $stats['income_today']['debts']);

        $sameMonth = $yesterday->month === today()->month && $yesterday->year === today()->year;
        $this->assertSame(85.0 + ($sameMonth ? 630.0 : 0), $stats['income_month']['total']);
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

    public function test_partial_debt_payments_count_on_each_payment_date(): void
    {
        $user = User::factory()->admin()->create();
        $patient = Patient::factory()->create();
        $debt = Debt::factory()->create([
            'patient_id' => $patient->id,
            'source' => DebtSource::Visit,
            'amount' => 100,
            'paid_amount' => 25,
        ]);

        $olderPayment = today()->copy()->subDays(2)->setTime(10, 0);

        DebtPayment::factory()->create([
            'debt_id' => $debt->id,
            'user_id' => $user->id,
            'amount' => 15,
            'paid_at' => $olderPayment,
        ]);

        DebtPayment::factory()->create([
            'debt_id' => $debt->id,
            'user_id' => $user->id,
            'amount' => 10,
            'paid_at' => today()->setTime(11, 0),
        ]);

        Debt::factory()->create([
            'patient_id' => $patient->id,
            'amount' => 200,
            'paid_amount' => 0,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard', ['range' => 7]))->assertOk();
        $daily = $response->viewData('daily');
        $debts = $daily['datasets'][2]['data'];

        $todayIndex = array_search(today()->format('M j'), $daily['labels'], true);
        $olderIndex = array_search($olderPayment->format('M j'), $daily['labels'], true);

        $this->assertNotFalse($todayIndex);
        $this->assertNotFalse($olderIndex);
        $this->assertSame(10.0, $debts[$todayIndex]);
        $this->assertSame(15.0, $debts[$olderIndex]);
        $this->assertSame(10.0, $response->viewData('stats')['income_today']['debts']);
    }

    public function test_a_sale_with_several_items_is_not_double_counted(): void
    {
        $user = User::factory()->admin()->create();
        $sale = Sale::factory()->create([
            'user_id' => $user->id,
            'total_amount' => 50,
            'paid_amount' => 50,
            'sold_at' => today()->setTime(12, 0),
        ]);

        foreach ([20, 20, 10] as $lineTotal) {
            SaleItem::factory()->create([
                'sale_id' => $sale->id,
                'line_total' => $lineTotal,
            ]);
        }

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $stats = $response->viewData('stats');

        $this->assertSame(50.0, $stats['income_today']['sales']);
        $this->assertSame(50.0, $stats['income_month']['sales']);
        $this->assertSame(50.0, $response->viewData('month_split')['datasets'][0]['data'][0]);
    }

    public function test_debt_sources_and_top_medicines_are_ordered(): void
    {
        $user = User::factory()->admin()->create();
        $patient = Patient::factory()->create();

        $visitDebt = Debt::factory()->create([
            'patient_id' => $patient->id,
            'source' => DebtSource::Visit,
            'amount' => 40,
        ]);
        $saleDebt = Debt::factory()->create([
            'patient_id' => $patient->id,
            'source' => DebtSource::Sale,
            'amount' => 90,
        ]);

        DebtPayment::factory()->create([
            'debt_id' => $visitDebt->id,
            'user_id' => $user->id,
            'amount' => 12,
            'paid_at' => today()->setTime(9, 0),
        ]);
        DebtPayment::factory()->create([
            'debt_id' => $saleDebt->id,
            'user_id' => $user->id,
            'amount' => 33,
            'paid_at' => today()->setTime(10, 0),
        ]);

        $sale = Sale::factory()->create([
            'user_id' => $user->id,
            'sold_at' => today()->setTime(11, 0),
        ]);
        $low = Product::factory()->create(['name' => 'Low Medicine']);
        $high = Product::factory()->create(['name' => 'High Medicine']);

        SaleItem::factory()->create([
            'sale_id' => $sale->id,
            'product_id' => $low->id,
            'line_total' => 20,
        ]);
        SaleItem::factory()->create([
            'sale_id' => $sale->id,
            'product_id' => $high->id,
            'line_total' => 80,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $sources = $response->viewData('debt_sources');
        $topMedicines = $response->viewData('top_medicines');

        $this->assertSame(['Visit', 'Medicine'], $sources['labels']);
        $this->assertSame([12.0, 33.0], $sources['datasets'][0]['data']);
        $this->assertSame(['High Medicine', 'Low Medicine'], $topMedicines['labels']);
        $this->assertSame([80.0, 20.0], $topMedicines['datasets'][0]['data']);
    }

    public function test_range_toggle_changes_chart_days_and_zero_fills_missing_days(): void
    {
        $user = User::factory()->admin()->create();

        Sale::factory()->create([
            'user_id' => $user->id,
            'paid_amount' => 25,
            'sold_at' => today()->setTime(12, 0),
        ]);

        $seven = $this->actingAs($user)->get(route('dashboard', ['range' => 7]))->assertOk();
        $data = $seven->viewData('daily')['datasets'][0]['data'];

        $this->assertCount(7, $seven->viewData('daily')['labels']);
        $this->assertSame(array_fill(0, 6, 0.0), array_slice($data, 0, 6));
        $this->assertSame(25.0, $data[6]);

        $thirty = $this->get(route('dashboard', ['range' => 30]))->assertOk();
        $this->assertCount(30, $thirty->viewData('daily')['labels']);

        $this->assertSame(7, $this->get(route('dashboard', ['range' => 99]))->viewData('range'));
        $this->assertSame(7, $this->get(route('dashboard', ['range' => 'bad']))->viewData('range'));
    }

    public function test_dashboard_is_admin_only_and_empty_charts_show_empty_states(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertForbidden();

        $response = $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertOk();

        $response->assertSee('Income today')
            ->assertSee('Income this month')
            ->assertSee('No data yet');

        $this->assertSame(4, substr_count($response->getContent(), 'No data yet'));
        $this->assertSame(7, $response->viewData('range'));
    }

    public function test_dashboard_html_loads_chart_script_canvases_and_data(): void
    {
        $user = User::factory()->admin()->create();

        $sale = Sale::factory()->create([
            'user_id' => $user->id,
            'paid_amount' => 25,
            'sold_at' => today()->setTime(12, 0),
        ]);

        SaleItem::factory()->create([
            'sale_id' => $sale->id,
            'line_total' => 25,
        ]);

        $debt = Debt::factory()->create([
            'source' => DebtSource::Visit,
            'amount' => 10,
        ]);

        DebtPayment::factory()->create([
            'debt_id' => $debt->id,
            'user_id' => $user->id,
            'amount' => 10,
            'paid_at' => today()->setTime(13, 0),
        ]);

        $html = $this->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();

        foreach (['income-trend', 'income-split', 'debt-sources', 'top-medicines'] as $id) {
            $this->assertStringContainsString('id="'.$id.'"', $html);
            $this->assertStringContainsString('id="'.$id.'-config"', $html);
        }

        $this->assertStringNotContainsString('>JSON.parse(', $html);
        $this->assertStringContainsString('{"type":"bar"', $html);

        if (preg_match('/src="([^"]*charts-[^"]*\.js)"/', $html, $matches)) {
            $this->assertFileExists(public_path(ltrim(parse_url($matches[1], PHP_URL_PATH), '/')));
        } else {
            $this->assertStringContainsString('/resources/js/charts.js', $html);
        }

        $this->assertStringContainsString('"datasets"', $html);
        $this->assertStringContainsString('"label":"Medicine sales"', $html);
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

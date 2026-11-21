<?php

namespace Tests\Feature\Clinic;

use App\Enums\DebtSource;
use App\Enums\VisitStatus;
use App\Models\Debt;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_finishing_with_paid_saves_the_fee_and_creates_no_debt(): void
    {
        $user = User::factory()->create();
        $visit = $this->visit($user);

        $this->actingAs($user)->post(route('visits.finish', $visit), [
            'prescription_text' => 'Paracetamol 500mg, 1 tablet three times daily for 3 days.',
            'payment_status' => 'paid',
            'consultation_fee' => 20,
            'paid_now' => 0,
        ])->assertRedirect(route('doctor.index'))->assertSessionHas('status');

        $visit->refresh();

        $this->assertSame(VisitStatus::Finished, $visit->status);
        $this->assertSame('20.00', $visit->consultation_fee);
        $this->assertSame('20.00', $visit->consultation_paid);
        $this->assertNotNull($visit->consultation_paid_at);
        $this->assertDatabaseCount('debts', 0);
    }

    public function test_finishing_on_credit_creates_a_visit_debt_for_the_full_fee(): void
    {
        $user = User::factory()->create();
        $patient = Patient::factory()->create();
        $visit = $this->visit($user, $patient);

        $this->actingAs($user)->post(route('visits.finish', $visit), [
            'prescription_text' => 'Rest and fluids.',
            'payment_status' => 'credit',
            'consultation_fee' => 20,
            'paid_now' => 0,
        ])->assertRedirect(route('doctor.index'));

        $debt = Debt::query()->sole();

        $this->assertSame($patient->id, $debt->patient_id);
        $this->assertSame($visit->id, $debt->visit_id);
        $this->assertSame(DebtSource::Visit, $debt->source);
        $this->assertSame('20.00', $debt->amount);
        $this->assertSame('0.00', $debt->paid_amount);
        $this->assertSame('0.00', $visit->fresh()->consultation_paid);
        $this->assertNull($visit->fresh()->consultation_paid_at);
    }

    public function test_finishing_on_credit_with_a_partial_payment_keeps_only_the_remainder_as_debt(): void
    {
        $user = User::factory()->create();
        $visit = $this->visit($user);

        $this->actingAs($user)->post(route('visits.finish', $visit), [
            'prescription_text' => 'Follow up in one week.',
            'payment_status' => 'credit',
            'consultation_fee' => 20,
            'paid_now' => 5,
        ])->assertRedirect(route('doctor.index'));

        $this->assertSame('5.00', $visit->fresh()->consultation_paid);
        $this->assertNotNull($visit->fresh()->consultation_paid_at);
        $this->assertSame('15.00', Debt::query()->sole()->amount);
    }

    public function test_a_zero_fee_creates_no_debt(): void
    {
        $user = User::factory()->create();
        $visit = $this->visit($user);

        $this->actingAs($user)->post(route('visits.finish', $visit), [
            'prescription_text' => 'Free consultation.',
            'payment_status' => 'credit',
            'consultation_fee' => 0,
            'paid_now' => 0,
        ])->assertRedirect(route('doctor.index'));

        $this->assertSame('0.00', $visit->fresh()->consultation_fee);
        $this->assertSame('0.00', $visit->fresh()->consultation_paid);
        $this->assertDatabaseCount('debts', 0);
    }

    public function test_invalid_payment_or_visit_state_leaves_no_partial_data(): void
    {
        $user = User::factory()->create();
        $visit = $this->visit($user);

        $this->actingAs($user)->post(route('visits.finish', $visit), [
            'prescription_text' => 'Should not be saved.',
            'payment_status' => 'credit',
            'consultation_fee' => 20,
            'paid_now' => 20,
        ])->assertSessionHasErrors('paid_now');

        $visit->refresh();

        $this->assertSame(VisitStatus::InProgress, $visit->status);
        $this->assertNull($visit->consultation_fee);
        $this->assertNull($visit->prescription_text);
        $this->assertDatabaseCount('debts', 0);

        $waiting = $this->visit($user, null, false);

        $this->actingAs($user)->post(route('visits.finish', $waiting), [
            'prescription_text' => 'Should still not be saved.',
            'payment_status' => 'paid',
            'consultation_fee' => 20,
            'paid_now' => 0,
        ])->assertSessionHas('error');

        $waiting->refresh();

        $this->assertSame(VisitStatus::Waiting, $waiting->status);
        $this->assertNull($waiting->consultation_fee);
        $this->assertDatabaseCount('debts', 0);
    }

    private function visit(User $doctor, ?Patient $patient = null, bool $assignDoctor = true): Visit
    {
        return Visit::factory()->create([
            'patient_id' => ($patient ?? Patient::factory()->create())->id,
            'doctor_id' => $assignDoctor ? $doctor->id : null,
            'visit_date' => today(),
            'status' => $assignDoctor ? VisitStatus::InProgress : VisitStatus::Waiting,
        ]);
    }
}

<?php

namespace Tests\Feature\Clinic;

use App\Enums\VisitStatus;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VisitPaperTest extends TestCase
{
    use RefreshDatabase;

    public function test_finished_visit_paper_shows_doctor_patient_prescription_and_credit_summary(): void
    {
        $user = User::factory()->create(['name' => 'Dr Hassan']);
        $visit = $this->finishedVisit([
            'doctor_id' => $user->id,
            'prescription_text' => "Amoxicillin 500mg, 1 capsule three times daily.\nParacetamol 500mg when needed.",
        ]);

        $this->actingAs($user)
            ->get(route('visits.paper', $visit))
            ->assertOk()
            ->assertSee('@page { size: A5 portrait; margin: 10mm; }')
            ->assertSee('Dr Hassan')
            ->assertSee('Fadumo Ali')
            ->assertSee("Amoxicillin 500mg, 1 capsule three times daily.\nParacetamol 500mg when needed.")
            ->assertSee('Consultation fee')
            ->assertSee('$20.00')
            ->assertSee('Paid')
            ->assertSee('$5.00')
            ->assertSee('Remaining (on credit)')
            ->assertSee('$15.00')
            ->assertSee('Doctor signature')
            ->assertDontSee('987654')
            ->assertDontSee('987655');
    }

    public function test_paid_in_full_visit_shows_no_remaining_amount(): void
    {
        $user = User::factory()->create();
        $visit = $this->finishedVisit([
            'doctor_id' => $user->id,
            'consultation_paid' => 20,
        ]);

        $this->actingAs($user)
            ->get(route('visits.paper', $visit))
            ->assertOk()
            ->assertSee('Paid in full')
            ->assertDontSee('Remaining (on credit)')
            ->assertDontSee('$0.00');
    }

    public function test_unfinished_visit_cannot_be_printed(): void
    {
        $user = User::factory()->create();
        $visit = $this->finishedVisit([
            'doctor_id' => null,
            'status' => VisitStatus::Waiting,
        ]);

        $this->from(route('doctor.index'))
            ->actingAs($user)
            ->get(route('visits.paper', $visit))
            ->assertRedirect(route('doctor.index'))
            ->assertSessionHas('error', 'Only finished visits can be printed.');
    }

    public function test_empty_pharmacy_config_renders_without_logo_address_or_phone(): void
    {
        config()->set([
            'pharmacy.name' => 'Pharmacy',
            'pharmacy.address' => '',
            'pharmacy.phone' => '',
            'pharmacy.logo' => null,
            'pharmacy.doctor_name' => '',
        ]);

        $user = User::factory()->create();
        $visit = $this->finishedVisit(['doctor_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('visits.paper', $visit))
            ->assertOk()
            ->assertSee('Pharmacy')
            ->assertDontSee('<img', false);
    }

    public function test_pharmacy_config_values_and_doctor_fallback_appear_on_paper(): void
    {
        config()->set([
            'pharmacy.name' => 'City Pharmacy',
            'pharmacy.address' => '12 Main Street',
            'pharmacy.phone' => '+252 61 000 0000',
            'pharmacy.logo' => 'logos/pharmacy.png',
            'pharmacy.doctor_name' => 'Dr Fallback',
        ]);

        $user = User::factory()->create();
        $visit = $this->finishedVisit(['doctor_id' => null]);

        $this->actingAs($user)
            ->get(route('visits.paper', $visit))
            ->assertOk()
            ->assertSee('City Pharmacy')
            ->assertSee('12 Main Street')
            ->assertSee('+252 61 000 0000')
            ->assertSee('logos/pharmacy.png')
            ->assertSee('Dr Fallback');
    }

    public static function roles(): array
    {
        return [
            'user' => [false],
            'admin' => [true],
        ];
    }

    #[DataProvider('roles')]
    public function test_admin_and_user_roles_can_open_paper(bool $admin): void
    {
        $user = $admin ? User::factory()->admin()->create() : User::factory()->create();
        $visit = $this->finishedVisit(['doctor_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('visits.paper', $visit))
            ->assertOk();
    }

    public function test_finishing_a_visit_offers_a_print_paper_button(): void
    {
        $user = User::factory()->create();
        $visit = Visit::factory()->create([
            'patient_id' => Patient::factory(),
            'doctor_id' => $user->id,
            'status' => VisitStatus::InProgress,
        ]);

        $this->actingAs($user)
            ->post(route('visits.finish', $visit), [
                'prescription_text' => 'Rest and fluids.',
                'payment_status' => 'paid',
                'consultation_fee' => 10,
            ])
            ->assertRedirect(route('doctor.index'));

        $this->actingAs($user)
            ->get(route('doctor.index'))
            ->assertOk()
            ->assertSee('Print paper')
            ->assertSee(route('visits.paper', $visit));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function finishedVisit(array $attributes = []): Visit
    {
        $patient = Patient::factory()->make([
            'name' => 'Fadumo Ali',
            'phone' => '+252617777777',
        ]);
        $patient->id = 987655;
        $patient->save();

        $visit = Visit::factory()->make(array_merge([
            'patient_id' => $patient->id,
            'doctor_id' => User::factory()->create(['name' => 'Dr Hassan'])->id,
            'visit_date' => '2026-11-28',
            'status' => VisitStatus::Finished,
            'prescription_text' => "Amoxicillin 500mg, 1 capsule three times daily.\nParacetamol 500mg when needed.",
            'consultation_fee' => 20,
            'consultation_paid' => 5,
            'consultation_paid_at' => now(),
        ], $attributes));
        $visit->id = 987654;
        $visit->save();

        return $visit;
    }
}

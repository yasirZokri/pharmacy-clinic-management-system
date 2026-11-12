<?php

namespace Tests\Feature\Clinic;

use App\Enums\VisitStatus;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrescriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_printable_prescription_renders_for_a_finished_visit(): void
    {
        $user = User::factory()->create();
        $patient = Patient::factory()->create([
            'name' => 'Fadumo Ali',
            'phone' => '+252617777777',
        ]);

        $visit = Visit::factory()->create([
            'patient_id' => $patient->id,
            'doctor_id' => $user->id,
            'visit_date' => today(),
            'status' => VisitStatus::Finished,
            'prescription_text' => "Amoxicillin 500mg, 1 capsule three times daily for 5 days.\nParacetamol 500mg when needed.",
        ]);

        $this->actingAs($user)
            ->get(route('visits.prescription', $visit))
            ->assertOk()
            ->assertSee(config('app.name'))
            ->assertSee('Fadumo Ali')
            ->assertSee('+252617777777')
            ->assertSee('Amoxicillin 500mg, 1 capsule three times daily for 5 days.')
            ->assertSee('Print');
    }

    public function test_the_printable_prescription_is_not_available_for_a_waiting_visit(): void
    {
        $user = User::factory()->create();

        $visit = Visit::factory()->create([
            'doctor_id' => null,
            'visit_date' => today(),
            'status' => VisitStatus::InProgress,
        ]);

        $this->actingAs($user)
            ->get(route('visits.prescription', $visit))
            ->assertNotFound();
    }
}

<?php

namespace Tests\Feature\Clinic;

use App\Enums\VisitStatus;
use App\Models\Batch;
use App\Models\Patient;
use App\Models\Product;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_visit_can_be_created_from_the_patients_list(): void
    {
        $user = User::factory()->create();
        $patient = Patient::factory()->create(['name' => 'Maryan Ahmed']);

        $this->actingAs($user)
            ->post(route('patients.visits.store', $patient), [
                'complaint' => 'Fever and headache for two days',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('visits', [
            'patient_id' => $patient->id,
            'doctor_id' => null,
            'visit_date' => today()->toDateString(),
            'status' => VisitStatus::Waiting->value,
            'complaint' => 'Fever and headache for two days',
        ]);

        $this->actingAs($user)
            ->get(route('doctor.index'))
            ->assertOk()
            ->assertSee('Maryan Ahmed')
            ->assertSee('Fever and headache for two days');
    }

    public function test_a_patient_cannot_have_two_active_visits_today(): void
    {
        $user = User::factory()->create();
        $patient = Patient::factory()->create();

        Visit::factory()->create([
            'patient_id' => $patient->id,
            'doctor_id' => null,
            'visit_date' => today(),
            'status' => VisitStatus::Waiting,
        ]);

        $this->actingAs($user)
            ->post(route('patients.visits.store', $patient), [
                'complaint' => 'Second attempt',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('visits', 1);
    }

    public function test_the_full_visit_flow_goes_waiting_then_in_progress_then_finished(): void
    {
        $user = User::factory()->create();
        $patient = Patient::factory()->create();

        $this->actingAs($user)
            ->post(route('patients.visits.store', $patient), [
                'complaint' => 'Fever for two days',
            ])
            ->assertRedirect();

        $visit = Visit::query()->latest('id')->firstOrFail();

        $this->assertSame(VisitStatus::Waiting, $visit->status);
        $this->assertNull($visit->doctor_id);

        $this->actingAs($user)
            ->post(route('visits.start', $visit))
            ->assertRedirect(route('doctor.index'));

        $visit->refresh();

        $this->assertSame($user->id, $visit->doctor_id);
        $this->assertSame(VisitStatus::InProgress, $visit->status);

        $this->actingAs($user)->post(route('visits.finish', $visit), [
            'prescription_text' => 'Paracetamol 500mg, 1 tablet three times daily for 3 days.',
        ])->assertRedirect(route('doctor.index'));

        $visit->refresh();

        $this->assertSame(VisitStatus::Finished, $visit->status);
        $this->assertSame(
            'Paracetamol 500mg, 1 tablet three times daily for 3 days.',
            $visit->prescription_text,
        );
    }

    public function test_a_second_visit_cannot_be_started_while_one_is_in_progress(): void
    {
        $user = User::factory()->create();

        Visit::factory()->create([
            'doctor_id' => $user->id,
            'visit_date' => today(),
            'status' => VisitStatus::InProgress,
        ]);

        $waiting = Visit::factory()->create([
            'doctor_id' => null,
            'visit_date' => today(),
            'status' => VisitStatus::Waiting,
        ]);

        $this->actingAs($user)
            ->post(route('visits.start', $waiting))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNull($waiting->fresh()->doctor_id);
        $this->assertSame(VisitStatus::Waiting, $waiting->fresh()->status);

        $this->actingAs($user)
            ->get(route('doctor.index'))
            ->assertOk()
            ->assertSee('Finish the current visit to start another patient.');
    }

    public function test_a_waiting_visit_can_be_cancelled_from_the_doctor_page(): void
    {
        $user = User::factory()->create();

        $waiting = Visit::factory()->create([
            'doctor_id' => null,
            'visit_date' => today(),
            'status' => VisitStatus::Waiting,
        ]);

        $active = Visit::factory()->create([
            'doctor_id' => $user->id,
            'visit_date' => today(),
            'status' => VisitStatus::InProgress,
        ]);

        $this->actingAs($user)
            ->delete(route('visits.cancel', $waiting))
            ->assertRedirect();

        $this->assertDatabaseMissing('visits', ['id' => $waiting->id]);

        $this->actingAs($user)
            ->delete(route('visits.cancel', $active))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('visits', ['id' => $active->id]);
    }

    public function test_invalid_visit_transitions_are_rejected_with_a_friendly_alert(): void
    {
        $user = User::factory()->create();

        $waiting = Visit::factory()->create([
            'doctor_id' => null,
            'visit_date' => today(),
            'status' => VisitStatus::Waiting,
        ]);

        $this->actingAs($user)->post(route('visits.finish', $waiting), [
            'prescription_text' => 'Should not be saved.',
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertSame(VisitStatus::Waiting, $waiting->fresh()->status);
        $this->assertNull($waiting->fresh()->prescription_text);

        $finished = Visit::factory()->create([
            'doctor_id' => $user->id,
            'visit_date' => today(),
            'status' => VisitStatus::Finished,
        ]);

        $this->actingAs($user)
            ->post(route('visits.start', $finished))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(VisitStatus::Finished, $finished->fresh()->status);
    }

    public function test_finishing_a_visit_does_not_change_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $batch = Batch::factory()->create([
            'product_id' => $product->id,
            'quantity_received' => 50,
            'quantity_remaining' => 50,
        ]);

        $visit = Visit::factory()->create([
            'doctor_id' => $user->id,
            'visit_date' => today(),
            'status' => VisitStatus::InProgress,
        ]);

        $this->actingAs($user)->post(route('visits.finish', $visit), [
            'prescription_text' => 'Ibuprofen 400mg, 1 tablet twice daily after food.',
        ])->assertRedirect();

        $this->assertSame(50, $batch->fresh()->quantity_remaining);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
    }
}

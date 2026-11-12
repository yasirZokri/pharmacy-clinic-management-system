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

    public function test_a_visit_can_be_registered_for_an_existing_patient(): void
    {
        $user = User::factory()->create();
        $patient = Patient::factory()->create(['name' => 'Maryan Ahmed']);

        $this->actingAs($user)->post(route('queue.store'), [
            'patient_id' => $patient->id,
            'complaint' => 'Fever and headache for two days',
        ])->assertRedirect(route('queue.index'));

        $this->assertDatabaseHas('visits', [
            'patient_id' => $patient->id,
            'doctor_id' => null,
            'status' => VisitStatus::InProgress->value,
            'complaint' => 'Fever and headache for two days',
        ]);

        $this->actingAs($user)
            ->get(route('queue.index'))
            ->assertOk()
            ->assertSee('Maryan Ahmed')
            ->assertSee('Fever and headache for two days');
    }

    public function test_a_visit_can_be_registered_with_a_new_patient(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('queue.store'), [
            'patient_name' => 'Cabdi Nuur',
            'patient_phone' => '+252635555555',
            'patient_age' => 42,
            'complaint' => 'Lower back pain',
        ])->assertRedirect(route('queue.index'));

        $patient = Patient::query()->sole();

        $this->assertSame('Cabdi Nuur', $patient->name);
        $this->assertSame('+252635555555', $patient->phone);
        $this->assertSame(42, $patient->age);

        $this->assertDatabaseHas('visits', [
            'patient_id' => $patient->id,
            'status' => VisitStatus::InProgress->value,
        ]);
    }

    public function test_a_waiting_visit_can_be_started_and_finished(): void
    {
        $user = User::factory()->create();
        $visit = Visit::factory()->create([
            'doctor_id' => null,
            'visit_date' => today(),
            'status' => VisitStatus::InProgress,
        ]);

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

    public function test_invalid_visit_transitions_are_rejected_with_a_friendly_alert(): void
    {
        $user = User::factory()->create();

        $waiting = Visit::factory()->create([
            'doctor_id' => null,
            'visit_date' => today(),
            'status' => VisitStatus::InProgress,
        ]);

        $this->actingAs($user)->post(route('visits.finish', $waiting), [
            'prescription_text' => 'Should not be saved.',
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertSame(VisitStatus::InProgress, $waiting->fresh()->status);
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

    public function test_a_waiting_visit_can_be_cancelled_but_a_started_one_cannot(): void
    {
        $user = User::factory()->create();

        $waiting = Visit::factory()->create([
            'doctor_id' => null,
            'visit_date' => today(),
            'status' => VisitStatus::InProgress,
        ]);

        $this->actingAs($user)
            ->delete(route('queue.cancel', $waiting))
            ->assertRedirect(route('queue.index'));

        $this->assertDatabaseMissing('visits', ['id' => $waiting->id]);

        $started = Visit::factory()->create([
            'doctor_id' => $user->id,
            'visit_date' => today(),
            'status' => VisitStatus::InProgress,
        ]);

        $this->actingAs($user)
            ->delete(route('queue.cancel', $started))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('visits', ['id' => $started->id]);
    }
}

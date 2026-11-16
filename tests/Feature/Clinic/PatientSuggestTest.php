<?php

namespace Tests\Feature\Clinic;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientSuggestTest extends TestCase
{
    use RefreshDatabase;

    public function test_suggest_ranks_starts_with_matches_first_and_limits_results(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 9) as $number) {
            Patient::factory()->create(['name' => "Sara {$number}"]);
        }

        Patient::factory()->create(['name' => 'Ahmed Sara']);

        $suggestions = collect(
            $this->actingAs($user)
                ->getJson(route('patients.suggest', ['search' => 'sara']))
                ->assertOk()
                ->json('suggestions'),
        );

        $this->assertCount(8, $suggestions);
        $this->assertStringStartsWith('Sara', $suggestions->first()['name']);
    }

    public function test_suggest_requires_login_and_returns_nothing_for_an_empty_search(): void
    {
        $this->get(route('patients.suggest', ['search' => 'sara']))->assertRedirect(route('login'));

        $user = User::factory()->create();
        Patient::factory()->create(['name' => 'Sara Ahmed']);

        $this->actingAs($user)
            ->getJson(route('patients.suggest', ['search' => '']))
            ->assertOk()
            ->assertJsonCount(0, 'suggestions');
    }

    public function test_a_patient_can_be_quick_added_from_the_payment_popup(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('patients.quick-store'), [
                'name' => 'New Patient',
                'phone' => '+252612345678',
            ])
            ->assertCreated()
            ->assertJsonPath('patient.name', 'New Patient');

        $this->assertDatabaseHas('patients', [
            'name' => 'New Patient',
            'phone' => '+252612345678',
        ]);

        $this->actingAs($user)
            ->postJson(route('patients.quick-store'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }
}

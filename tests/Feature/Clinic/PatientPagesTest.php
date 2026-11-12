<?php

namespace Tests\Feature\Clinic;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_patients_can_be_created_updated_and_soft_deleted(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('patients.store'), [
            'name' => 'Amina Yusuf',
            'phone' => '+252612345678',
            'age' => 34,
            'allergies' => 'Penicillin',
        ])->assertRedirect();

        $patient = Patient::query()->sole();

        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'name' => 'Amina Yusuf',
            'phone' => '+252612345678',
            'age' => 34,
            'allergies' => 'Penicillin',
        ]);

        $this->actingAs($user)->patch(route('patients.update', $patient), [
            'name' => 'Amina Yusuf Ali',
            'phone' => '+252698765432',
            'age' => 35,
            'allergies' => 'Penicillin, sulfa drugs',
        ])->assertRedirect(route('patients.show', $patient));

        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'name' => 'Amina Yusuf Ali',
            'phone' => '+252698765432',
            'age' => 35,
        ]);

        $this->actingAs($user)
            ->delete(route('patients.destroy', $patient))
            ->assertRedirect(route('patients.index'));

        $this->assertSoftDeleted('patients', ['id' => $patient->id]);

        $this->actingAs($user)
            ->get(route('patients.index'))
            ->assertOk()
            ->assertDontSee('Amina Yusuf Ali');
    }

    public function test_patients_can_be_searched_by_name_or_phone(): void
    {
        $user = User::factory()->create();

        Patient::factory()->create(['name' => 'Hodan Farah', 'phone' => '+252611111111']);
        Patient::factory()->create(['name' => 'Yusuf Osman', 'phone' => '+252622222222']);

        $byName = $this->actingAs($user)
            ->get(route('patients.index', ['search' => 'Hodan']))
            ->assertOk()
            ->viewData('patients')
            ->pluck('name');

        $this->assertTrue($byName->contains('Hodan Farah'));
        $this->assertFalse($byName->contains('Yusuf Osman'));

        $byPhone = $this->actingAs($user)
            ->get(route('patients.index', ['search' => '622222222']))
            ->assertOk()
            ->viewData('patients')
            ->pluck('name');

        $this->assertTrue($byPhone->contains('Yusuf Osman'));
        $this->assertFalse($byPhone->contains('Hodan Farah'));
    }
}

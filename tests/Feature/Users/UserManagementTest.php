<?php

namespace Tests\Feature\Users;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_list_and_create_users(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create(['name' => 'Staff One']);

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Staff One')
            ->assertSee($staff->email)
            ->assertSee('Admin')
            ->assertSee('User');

        $this->post(route('users.store'), [
            'name' => 'New Staff',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'user',
        ])->assertRedirect(route('users.index'));

        $created = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertSame(UserRole::User, $created->role);
        $this->assertTrue(Hash::check('password123', $created->password));
    }

    public function test_create_validates_email_password_and_role(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('users.store'), [
            'name' => 'Bad',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
            'role' => 'owner',
        ])->assertSessionHasErrors(['email', 'password', 'role']);

        $existing = User::factory()->create();

        $this->post(route('users.store'), [
            'name' => 'Duplicate',
            'email' => $existing->email,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'user',
        ])->assertSessionHasErrors('email');
    }

    public function test_a_deleted_users_email_gets_a_friendly_validation_message(): void
    {
        $admin = User::factory()->admin()->create();
        $deleted = User::factory()->create();
        $deleted->delete();

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Reuse',
            'email' => $deleted->email,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'user',
        ])->assertSessionHasErrors(['email' => 'This email was used by a deleted user.']);
    }

    public function test_edit_keeps_the_old_password_when_left_blank(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $oldHash = $staff->password;

        $this->actingAs($admin)->patch(route('users.update', $staff), [
            'name' => 'Renamed',
            'email' => $staff->email,
            'role' => 'user',
            'password' => '',
        ])->assertRedirect(route('users.index'));

        $staff->refresh();

        $this->assertSame('Renamed', $staff->name);
        $this->assertSame($oldHash, $staff->password);
    }

    public function test_edit_validates_and_updates_the_password(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();

        $this->actingAs($admin)->patch(route('users.update', $staff), [
            'name' => $staff->name,
            'email' => $staff->email,
            'role' => 'user',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->patch(route('users.update', $staff), [
            'name' => $staff->name,
            'email' => $staff->email,
            'role' => 'user',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertRedirect(route('users.index'));

        $this->assertTrue(Hash::check('newpassword123', $staff->fresh()->password));
    }

    public function test_an_admin_cannot_delete_themselves(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('users.destroy', $admin))
            ->assertRedirect()
            ->assertSessionHas('error', 'You cannot delete your own account.');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'deleted_at' => null]);
    }

    public function test_the_last_admin_cannot_be_demoted(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create();

        $this->actingAs($admin)->patch(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'user',
        ])->assertRedirect()->assertSessionHas('error', 'The last admin cannot be demoted.');

        $this->assertSame(UserRole::Admin, $admin->fresh()->role);

        User::factory()->admin()->create();

        $this->patch(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'user',
        ])->assertRedirect(route('users.index'));

        $this->assertSame(UserRole::User, $admin->fresh()->role);
    }

    public function test_deleting_a_user_removes_their_sessions(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();

        DB::table('sessions')->insert([
            'id' => 'session-12345678901234567890',
            'user_id' => $staff->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => 'test',
            'last_activity' => time(),
        ]);

        $this->actingAs($admin)
            ->delete(route('users.destroy', $staff))
            ->assertRedirect(route('users.index'));

        $this->assertTrue($staff->fresh()->trashed());
        $this->assertDatabaseMissing('sessions', ['user_id' => $staff->id]);
    }

    public function test_a_soft_deleted_user_cannot_log_in(): void
    {
        $staff = User::factory()->create();
        $staff->delete();

        $this->post('/login', [
            'email' => $staff->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_create_user_command_uses_the_requested_role(): void
    {
        User::factory()->create();

        $this->artisan('app:create-user', ['--role' => 'user'])
            ->expectsQuestion('Name', 'Command User')
            ->expectsQuestion('Email', 'command@example.com')
            ->expectsQuestion('Password', 'password123')
            ->expectsQuestion('Confirm password', 'password123')
            ->assertSuccessful();

        $this->assertSame(
            UserRole::User,
            User::where('email', 'command@example.com')->firstOrFail()->role,
        );
    }

    public function test_create_user_command_forces_admin_when_there_are_no_users(): void
    {
        $this->artisan('app:create-user', ['--role' => 'user'])
            ->expectsQuestion('Name', 'First User')
            ->expectsQuestion('Email', 'first@example.com')
            ->expectsQuestion('Password', 'password123')
            ->expectsQuestion('Confirm password', 'password123')
            ->assertSuccessful();

        $this->assertSame(UserRole::Admin, User::firstOrFail()->role);
    }
}

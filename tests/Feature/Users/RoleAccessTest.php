<?php

namespace Tests\Feature\Users;

use App\Models\Batch;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_normal_user_gets_403_on_admin_pages(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertForbidden()
            ->assertSee('You do not have access to this page')
            ->assertSee('Back to home page');

        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('users.create'))->assertForbidden();
        $this->get(route('users.edit', $other))->assertForbidden();
        $this->post(route('users.store'), [])->assertForbidden();
        $this->delete(route('users.destroy', $other))->assertForbidden();
    }

    public function test_an_admin_can_open_admin_pages(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->create();

        $this->actingAs($admin);

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('users.index'))->assertOk();
        $this->get(route('users.create'))->assertOk();
        $this->get(route('users.edit', $other))->assertOk();
    }

    public function test_a_normal_user_can_access_the_rest_of_the_app(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $batch = Batch::factory()->create([
            'product_id' => $product->id,
            'quantity_remaining' => 0,
        ]);

        $this->actingAs($user);

        $this->get(route('sales.create'))->assertOk();
        $this->get(route('patients.index'))->assertOk();
        $this->get(route('doctor.index'))->assertOk();
        $this->get(route('debts.index'))->assertOk();
        $this->get(route('products.index'))->assertOk();
        $this->get(route('products.edit', $product))->assertOk();
        $this->get(route('stock.index'))->assertOk();

        $this->post(route('batches.write-off', $batch), [
            'type' => 'damaged',
            'quantity' => 1,
        ])->assertRedirect();

        $this->post(route('stock.discard-expired'))->assertRedirect();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('users.index'))->assertRedirect(route('login'));
    }

    public function test_sidebar_shows_admin_links_only_to_admins(): void
    {
        $dashboard = route('dashboard');
        $users = route('users.index');

        $this->actingAs(User::factory()->create())
            ->get(route('sales.create'))
            ->assertOk()
            ->assertDontSee('href="'.$dashboard.'"', false)
            ->assertDontSee('href="'.$users.'"', false);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('sales.create'))
            ->assertOk()
            ->assertSee('href="'.$dashboard.'"', false)
            ->assertSee('href="'.$users.'"', false);
    }

    public function test_root_redirects_to_the_users_home_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertRedirect(route('sales.create'));

        $this->actingAs(User::factory()->admin()->create())
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }
}

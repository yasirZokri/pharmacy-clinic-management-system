<?php

namespace Tests\Feature\Trust;

use App\Actions\DepositTrust;
use App\Enums\TrustTransactionType;
use App\Models\TrustHolder;
use App\Models\TrustTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_search_and_see_total_held(): void
    {
        $admin = User::factory()->admin()->create();
        $first = TrustHolder::factory()->create(['name' => 'Amanat One', 'phone' => '+252611111111']);
        $second = TrustHolder::factory()->create(['name' => 'Other Holder']);

        TrustTransaction::factory()->create([
            'trust_holder_id' => $first->id,
            'type' => TrustTransactionType::Deposit,
            'amount' => 100,
        ]);
        TrustTransaction::factory()->create([
            'trust_holder_id' => $second->id,
            'type' => TrustTransactionType::Deposit,
            'amount' => 50,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('amanat.index', ['search' => 'Amanat']))
            ->assertOk()
            ->assertSee('Amanat held')
            ->assertSee('Amanat One')
            ->assertSee('$150.00')
            ->assertDontSee('Other Holder');

        $this->assertCount(1, $response->viewData('holders'));
    }

    public function test_admin_can_add_a_trust_holder(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('amanat.store'), [
                'name' => 'Amanat Holder',
                'phone' => '+252622222222',
                'note' => 'Trusted neighbour',
            ])
            ->assertRedirect(route('amanat.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('trust_holders', [
            'name' => 'Amanat Holder',
            'phone' => '+252622222222',
            'note' => 'Trusted neighbour',
        ]);
    }

    public function test_holder_page_shows_balance_and_newest_transactions_first(): void
    {
        $admin = User::factory()->admin()->create();
        $holder = TrustHolder::factory()->create(['name' => 'Amanat Holder']);

        TrustTransaction::factory()->create([
            'trust_holder_id' => $holder->id,
            'type' => TrustTransactionType::Deposit,
            'amount' => 100,
            'transacted_at' => '2026-11-01',
            'note' => 'Older deposit',
        ]);
        TrustTransaction::factory()->create([
            'trust_holder_id' => $holder->id,
            'type' => TrustTransactionType::Withdrawal,
            'amount' => 40,
            'transacted_at' => '2026-11-28',
            'note' => 'Newest withdrawal',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('amanat.show', $holder))
            ->assertOk()
            ->assertSee('$60.00')
            ->assertSee('Newest withdrawal')
            ->assertSee('Older deposit')
            ->assertSee('2026-11-28');

        $this->assertSame(60.0, $response->viewData('balance'));
        $this->assertSame('Newest withdrawal', $response->viewData('holder')->transactions->first()->note);
    }

    public function test_deposit_and_withdraw_forms_record_transactions(): void
    {
        $admin = User::factory()->admin()->create();
        $holder = TrustHolder::factory()->create();

        $this->actingAs($admin)
            ->post(route('amanat.transactions.store', $holder), [
                'type' => TrustTransactionType::Deposit->value,
                'amount' => 100,
                'transacted_at' => '2026-11-28',
                'note' => 'Cash received',
            ])
            ->assertRedirect(route('amanat.show', $holder));

        $this->assertSame(100.0, $holder->balance());

        $this->actingAs($admin)
            ->post(route('amanat.transactions.store', $holder), [
                'type' => TrustTransactionType::Withdrawal->value,
                'amount' => 150,
                'transacted_at' => '2026-11-28',
            ])
            ->assertRedirect()
            ->assertSessionHas('error', 'Withdrawal cannot exceed the current balance of $100.00.');

        $this->actingAs($admin)
            ->post(route('amanat.transactions.store', $holder), [
                'type' => TrustTransactionType::Withdrawal->value,
                'amount' => 40,
                'transacted_at' => '2026-11-28',
                'note' => 'Cash returned',
            ])
            ->assertRedirect(route('amanat.show', $holder));

        $this->assertSame(60.0, $holder->balance());
        $this->assertDatabaseCount('trust_transactions', 2);
    }

    public function test_zero_and_negative_amounts_fail_validation(): void
    {
        $admin = User::factory()->admin()->create();
        $holder = TrustHolder::factory()->create();

        foreach ([0, -5] as $amount) {
            $this->actingAs($admin)
                ->post(route('amanat.transactions.store', $holder), [
                    'type' => TrustTransactionType::Deposit->value,
                    'amount' => $amount,
                    'transacted_at' => '2026-11-28',
                ])
                ->assertSessionHasErrors('amount');
        }

        $this->assertDatabaseCount('trust_transactions', 0);
    }

    public function test_transaction_edit_and_delete_routes_do_not_exist(): void
    {
        $admin = User::factory()->admin()->create();
        $holder = TrustHolder::factory()->create();
        $transaction = TrustTransaction::factory()->create(['trust_holder_id' => $holder->id]);

        $this->assertFalse(Route::has('amanat.transactions.edit'));
        $this->assertFalse(Route::has('amanat.transactions.destroy'));

        $this->actingAs($admin)
            ->patch('/amanat/transactions/'.$transaction->id, ['amount' => 1])
            ->assertNotFound();

        $this->actingAs($admin)
            ->delete('/amanat/transactions/'.$transaction->id)
            ->assertNotFound();
    }

    public function test_holder_with_transactions_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $holder = TrustHolder::factory()->create();
        TrustTransaction::factory()->create(['trust_holder_id' => $holder->id]);

        $this->actingAs($admin)
            ->delete(route('amanat.destroy', $holder))
            ->assertRedirect()
            ->assertSessionHas('error', 'This holder has transactions and cannot be deleted.');

        $this->assertModelExists($holder);
    }

    public function test_holder_without_transactions_can_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $holder = TrustHolder::factory()->create();

        $this->actingAs($admin)
            ->delete(route('amanat.destroy', $holder))
            ->assertRedirect(route('amanat.index'))
            ->assertSessionHas('status', 'Trust holder deleted.');

        $this->assertModelMissing($holder);
    }

    public function test_non_admin_gets_403_on_amanat_pages(): void
    {
        $user = User::factory()->create();
        $holder = TrustHolder::factory()->create();

        $this->actingAs($user);

        $this->get(route('amanat.index'))->assertForbidden();
        $this->get(route('amanat.create'))->assertForbidden();
        $this->get(route('amanat.show', $holder))->assertForbidden();
        $this->post(route('amanat.store'), ['name' => 'Nope'])->assertForbidden();
        $this->delete(route('amanat.destroy', $holder))->assertForbidden();

        $this->post(route('amanat.transactions.store', $holder), [
            'type' => TrustTransactionType::Deposit->value,
            'amount' => 10,
            'transacted_at' => '2026-11-28',
        ])->assertForbidden();
    }

    public function test_amanat_does_not_change_dashboard_or_income_numbers(): void
    {
        $admin = User::factory()->admin()->create();

        $before = $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->viewData('stats');

        $holder = TrustHolder::factory()->create();
        (new DepositTrust)->execute($holder->id, 500, '2026-11-28', 'Not income');

        $after = $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->viewData('stats');

        $this->assertSame($before, $after);
        $this->assertSame($before['income_today']['total'], $after['income_today']['total']);
    }

    public function test_amanat_sidebar_link_is_admin_only(): void
    {
        $amanat = 'href="'.route('amanat.index').'"';

        $this->actingAs(User::factory()->create())
            ->get(route('sales.create'))
            ->assertOk()
            ->assertDontSee($amanat, false);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('sales.create'))
            ->assertOk()
            ->assertSee($amanat, false);
    }
}

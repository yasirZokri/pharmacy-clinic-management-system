<?php

namespace Tests\Feature\Trust;

use App\Actions\DepositTrust;
use App\Actions\WithdrawTrust;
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
        TrustHolder::factory()->create(['name' => 'Zero Holder']);

        (new DepositTrust)->execute($first->id, 100, '2026-11-28');
        (new DepositTrust)->execute($second->id, 50, '2026-11-28');

        $response = $this->actingAs($admin)
            ->get(route('amanat.index', ['search' => 'Amanat']))
            ->assertOk()
            ->assertSee('Amanat held')
            ->assertSee('Amanat One')
            ->assertSee('$150.00')
            ->assertDontSee('Other Holder');

        $this->assertCount(1, $response->viewData('holders'));
        $this->assertSame(150.0, $response->viewData('totalHeld'));
    }

    public function test_zero_balance_holders_are_hidden_until_toggled(): void
    {
        $admin = User::factory()->admin()->create();
        $holder = TrustHolder::factory()->create(['name' => 'Funded Holder']);
        TrustHolder::factory()->create(['name' => 'Zero Holder']);
        (new DepositTrust)->execute($holder->id, 10, '2026-11-28');

        $this->actingAs($admin)
            ->get(route('amanat.index'))
            ->assertOk()
            ->assertSee('Funded Holder')
            ->assertDontSee('Zero Holder')
            ->assertSee('Show all');

        $this->get(route('amanat.index', ['show_all' => 1]))
            ->assertOk()
            ->assertSee('Zero Holder')
            ->assertSee('Hide zero balances');
    }

    public function test_name_search_finds_zero_balance_holders_without_toggle(): void
    {
        $admin = User::factory()->admin()->create();
        $holder = TrustHolder::factory()->create(['name' => 'Funded Holder']);
        TrustHolder::factory()->create(['name' => 'Zero Holder']);
        (new DepositTrust)->execute($holder->id, 10, '2026-11-28');

        $response = $this->actingAs($admin)
            ->get(route('amanat.index', ['search' => 'Zero']))
            ->assertOk()
            ->assertSee('Zero Holder')
            ->assertDontSee('Funded Holder');

        $this->assertCount(1, $response->viewData('holders'));
    }

    public function test_admin_can_add_a_trust_holder(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->post(route('amanat.store'), [
                'name' => 'Amanat Holder',
                'phone' => '+252622222222',
                'note' => 'Trusted neighbour',
            ])
            ->assertSessionHas('status');

        $holder = TrustHolder::query()->where('name', 'Amanat Holder')->firstOrFail();
        $response->assertRedirect(route('amanat.show', $holder));

        $this->assertDatabaseHas('trust_holders', [
            'name' => 'Amanat Holder',
            'phone' => '+252622222222',
            'note' => 'Trusted neighbour',
            'balance' => 0,
        ]);
        $this->assertDatabaseCount('trust_transactions', 0);
    }

    public function test_holder_created_with_initial_deposit_has_opening_deposit_transaction(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->post(route('amanat.store'), [
                'name' => 'Opening Holder',
                'initial_deposit' => '25.50',
            ])
            ->assertSessionHas('status');

        $holder = TrustHolder::query()->where('name', 'Opening Holder')->firstOrFail();
        $response->assertRedirect(route('amanat.show', $holder));

        $this->assertSame(25.5, round((float) $holder->balance, 2));
        $this->assertSame(25.5, $holder->recalculateBalance());
        $this->assertDatabaseHas('trust_transactions', [
            'trust_holder_id' => $holder->id,
            'type' => TrustTransactionType::Deposit->value,
            'amount' => 25.5,
            'transacted_at' => today()->toDateString(),
            'note' => 'Opening deposit',
        ]);
        $this->assertDatabaseCount('trust_transactions', 1);
    }

    public function test_empty_or_zero_initial_deposit_creates_holder_without_transactions(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['', '0', '0.00'] as $index => $initialDeposit) {
            $this->actingAs($admin)
                ->post(route('amanat.store'), [
                    'name' => 'No Deposit '.$index,
                    'initial_deposit' => $initialDeposit,
                ])
                ->assertRedirect();
        }

        $this->assertDatabaseCount('trust_holders', 3);
        $this->assertDatabaseCount('trust_transactions', 0);
        $this->assertSame(0.0, (float) TrustHolder::query()->sum('balance'));
    }

    public function test_invalid_initial_deposit_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['-1', 'abc'] as $index => $initialDeposit) {
            $this->actingAs($admin)
                ->post(route('amanat.store'), [
                    'name' => 'Invalid Holder '.$index,
                    'initial_deposit' => $initialDeposit,
                ])
                ->assertSessionHasErrors('initial_deposit');
        }

        $this->assertDatabaseCount('trust_holders', 0);
        $this->assertDatabaseCount('trust_transactions', 0);
    }

    public function test_holder_page_shows_balance_and_newest_transactions_first(): void
    {
        $admin = User::factory()->admin()->create();
        $holder = TrustHolder::factory()->create(['name' => 'Amanat Holder']);

        (new DepositTrust)->execute($holder->id, 100, '2026-11-01', 'Older deposit');
        (new WithdrawTrust)->execute($holder->id, 40, '2026-11-28', 'Newest withdrawal');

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

        $this->assertSame(100.0, (float) $holder->refresh()->balance);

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

        $this->assertSame(60.0, (float) $holder->refresh()->balance);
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
        $this->get(route('amanat.index', ['show_all' => 1]))->assertForbidden();
        $this->get(route('amanat.create'))->assertForbidden();
        $this->get(route('amanat.show', $holder))->assertForbidden();
        $this->post(route('amanat.store'), [
            'name' => 'Nope',
            'initial_deposit' => 10,
        ])->assertForbidden();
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
        (new WithdrawTrust)->execute($holder->id, 200, '2026-11-28', 'Still not income');

        $this->actingAs($admin)
            ->post(route('amanat.store'), [
                'name' => 'Opening Holder',
                'initial_deposit' => 300,
            ])
            ->assertRedirect();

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

<x-layout.app>
    <x-ui.page-header :title="$holder->name" subtitle="Amanat holder">
        <x-slot:actions>
            <x-ui.button :href="route('amanat.index')" variant="secondary">Back to Amanat</x-ui.button>

            <x-ui.confirm-button
                :action="route('amanat.destroy', $holder)"
                method="DELETE"
                message="Delete this trust holder?"
            >
                Delete holder
            </x-ui.confirm-button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card class="mb-6">
        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Current balance</p>
        <p class="mt-1 text-2xl font-semibold text-primary-700"><x-ui.money :amount="$balance" /></p>

        @if ($holder->phone || $holder->note)
            <div class="mt-3 grid gap-2 text-sm text-gray-600 sm:grid-cols-2">
                @if ($holder->phone)
                    <p><span class="text-gray-500">Phone:</span> {{ $holder->phone }}</p>
                @endif

                @if ($holder->note)
                    <p class="whitespace-pre-line"><span class="text-gray-500">Note:</span> {{ $holder->note }}</p>
                @endif
            </div>
        @endif
    </x-ui.card>

    <div class="grid gap-6 lg:grid-cols-2">
        @include('amanat._transaction-form', [
            'type' => \App\Enums\TrustTransactionType::Deposit,
            'holder' => $holder,
        ])

        @include('amanat._transaction-form', [
            'type' => \App\Enums\TrustTransactionType::Withdrawal,
            'holder' => $holder,
        ])
    </div>

    <x-ui.card class="mt-6">
        <x-slot:header>Transactions</x-slot:header>

        @if ($holder->transactions->isEmpty())
            <x-ui.empty-state title="No transactions yet" description="Record a deposit or withdrawal above." />
        @else
            <x-ui.table>
                <x-slot:head>
                    <x-ui.th>Date</x-ui.th>
                    <x-ui.th>Type</x-ui.th>
                    <x-ui.th align="right">Amount</x-ui.th>
                    <x-ui.th>Note</x-ui.th>
                </x-slot:head>

                @foreach ($holder->transactions as $transaction)
                    <tr class="hover:bg-gray-50">
                        <x-ui.td>{{ $transaction->transacted_at->format('Y-m-d') }}</x-ui.td>
                        <x-ui.td>
                            <x-ui.badge :color="$transaction->type->badgeColor()">
                                {{ $transaction->type->label() }}
                            </x-ui.badge>
                        </x-ui.td>
                        <x-ui.td align="right"><x-ui.money :amount="$transaction->amount" /></x-ui.td>
                        <x-ui.td class="max-w-xs whitespace-normal">{{ $transaction->note ?? '&mdash;' }}</x-ui.td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
</x-layout.app>

<x-layout.app>
    <x-ui.page-header title="Debts" subtitle="Patients with outstanding balances">
        <x-slot:actions>
            <x-ui.button
                :href="route('debts.index', array_filter(['search' => $search ?: null, 'all' => $showAll ? null : 1]))"
                variant="secondary"
            >
                {{ $showAll ? 'Show open only' : 'Show all' }}
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($errors->any())
        <x-ui.alert variant="error" :message="$errors->first()" />
    @endif

    <x-ui.card>
        <div class="mb-4">
            <x-ui.search-bar :action="route('debts.index')" placeholder="Search debtors by name or phone" />
        </div>

        @if ($debtors->isEmpty())
            <x-ui.empty-state
                :title="$search ? 'No matching debtors' : 'No debts recorded'"
                :description="$search ? 'Try a different name or phone number.' : 'Credit visits and sales will appear here.'"
            />
        @else
            <x-ui.table>
                <x-slot:head>
                    <x-ui.th>Patient</x-ui.th>
                    <x-ui.th>Phone</x-ui.th>
                    <x-ui.th align="right">{{ $showAll ? 'Debts' : 'Open debts' }}</x-ui.th>
                    <x-ui.th align="right">Total remaining</x-ui.th>
                    <x-ui.th align="right">Actions</x-ui.th>
                </x-slot:head>

                @foreach ($debtors as $debtor)
                    @php($remaining = round((float) $debtor->debts_amount - (float) $debtor->debts_paid, 2))

                    <tr class="hover:bg-gray-50">
                        <x-ui.td class="font-medium text-gray-900">
                            <a href="{{ route('debts.show', $debtor) }}" class="hover:text-primary-700">
                                {{ $debtor->name }}
                            </a>
                        </x-ui.td>
                        <x-ui.td>{{ $debtor->phone ?? '—' }}</x-ui.td>
                        <x-ui.td align="right">{{ $debtor->debts_count }}</x-ui.td>
                        <x-ui.td align="right" class="font-semibold text-red-600">
                            <x-ui.money :amount="$remaining" />
                        </x-ui.td>
                        <x-ui.td align="right">
                            <x-ui.button :href="route('debts.show', $debtor)" variant="info" size="sm">
                                View debts
                            </x-ui.button>
                        </x-ui.td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">
                {{ $debtors->links() }}
            </div>
        @endif
    </x-ui.card>
</x-layout.app>

<x-layout.app>
    <x-ui.page-header title="Amanat" subtitle="Money held in trust">
        <x-slot:actions>
            <x-ui.button
                :href="route('amanat.index', array_filter(['search' => $search ?: null, 'show_all' => $showAll ? null : 1]))"
                variant="secondary"
            >
                {{ $showAll ? 'Hide zero balances' : 'Show all' }}
            </x-ui.button>

            <x-ui.button :href="route('amanat.create')">Add holder</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card class="mb-6">
        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Amanat held</p>
        <p class="mt-1 text-2xl font-semibold text-primary-700"><x-ui.money :amount="$totalHeld" /></p>
    </x-ui.card>

    <x-ui.card>
        <div class="mb-4">
            <x-ui.search-bar :value="$search" placeholder="Search holders by name" />
        </div>

        @if ($holders->isEmpty())
            <x-ui.empty-state title="No trust holders yet" description="Add a holder to start recording Amanat.">
                <x-slot:action>
                    <x-ui.button :href="route('amanat.create')">Add holder</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <x-ui.table>
                <x-slot:head>
                    <x-ui.th>Name</x-ui.th>
                    <x-ui.th>Phone</x-ui.th>
                    <x-ui.th align="right">Balance</x-ui.th>
                    <x-ui.th align="right">Actions</x-ui.th>
                </x-slot:head>

                @foreach ($holders as $holder)
                    <tr class="hover:bg-gray-50">
                        <x-ui.td class="font-medium text-gray-900">
                            <a href="{{ route('amanat.show', $holder) }}" class="hover:text-primary-700">
                                {{ $holder->name }}
                            </a>
                        </x-ui.td>
                        <x-ui.td>{{ $holder->phone ?? '&mdash;' }}</x-ui.td>
                        <x-ui.td align="right"><x-ui.money :amount="$holder->balance" /></x-ui.td>
                        <x-ui.td align="right">
                            <div class="flex justify-end gap-2">
                                <x-ui.button :href="route('amanat.show', $holder)" variant="secondary" size="sm">
                                    View
                                </x-ui.button>

                                <x-ui.confirm-button
                                    :action="route('amanat.destroy', $holder)"
                                    method="DELETE"
                                    message="Delete this trust holder?"
                                >
                                    Delete
                                </x-ui.confirm-button>
                            </div>
                        </x-ui.td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">{{ $holders->links() }}</div>
        @endif
    </x-ui.card>
</x-layout.app>

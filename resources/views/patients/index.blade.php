<x-layout.app>
    <x-ui.page-header title="Patients" subtitle="Search, register and manage patient records">
        <x-slot:actions>
            <x-ui.button :href="route('patients.create')">Add patient</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <div class="mb-4">
            <x-ui.search-bar :action="route('patients.index')" placeholder="Search patients by name or phone" />
        </div>

        @if ($patients->isEmpty())
            <x-ui.empty-state
                :title="$search ? 'No matching patients' : 'No patients yet'"
                :description="$search ? 'Try a different name or phone number.' : 'Register your first patient to start tracking visits.'"
            >
                <x-slot:action>
                    <x-ui.button :href="route('patients.create')">Add patient</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <x-ui.table>
                <x-slot:head>
                    <x-ui.th>Name</x-ui.th>
                    <x-ui.th>Phone</x-ui.th>
                    <x-ui.th align="right">Age</x-ui.th>
                    <x-ui.th>Registered</x-ui.th>
                    <x-ui.th align="right">Actions</x-ui.th>
                </x-slot:head>

                @foreach ($patients as $patient)
                    <tr class="hover:bg-gray-50">
                        <x-ui.td class="font-medium text-gray-900">
                            <a href="{{ route('patients.show', $patient) }}" class="hover:text-primary-700">
                                {{ $patient->name }}
                            </a>
                        </x-ui.td>
                        <x-ui.td>{{ $patient->phone ?? '—' }}</x-ui.td>
                        <x-ui.td align="right">{{ $patient->age ?? '—' }}</x-ui.td>
                        <x-ui.td>{{ $patient->created_at->format('d M Y') }}</x-ui.td>
                        <x-ui.td align="right">
                            <div class="flex justify-end gap-2">
                                <x-ui.button :href="route('patients.show', $patient)" variant="secondary" size="sm">
                                    View
                                </x-ui.button>

                                <x-ui.button :href="route('patients.edit', $patient)" variant="secondary" size="sm">
                                    Edit
                                </x-ui.button>

                                <x-ui.confirm-button
                                    :action="route('patients.destroy', $patient)"
                                    method="DELETE"
                                    message="Delete this patient? Their visit history stays in the system."
                                >
                                    Delete
                                </x-ui.confirm-button>
                            </div>
                        </x-ui.td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">
                {{ $patients->links() }}
            </div>
        @endif
    </x-ui.card>
</x-layout.app>

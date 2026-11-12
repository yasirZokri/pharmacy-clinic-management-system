<x-layout.app>
    <x-ui.page-header :title="$patient->name" subtitle="Patient record and visit history">
        <x-slot:actions>
            <x-ui.button :href="route('patients.edit', $patient)" variant="secondary">Edit patient</x-ui.button>

            <x-ui.confirm-button
                :action="route('patients.destroy', $patient)"
                method="DELETE"
                message="Delete this patient? Their visit history stays in the system."
            >
                Delete patient
            </x-ui.confirm-button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card class="mb-6">
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Phone</dt>
                <dd class="mt-1 text-sm text-gray-900">{{ $patient->phone ?? '—' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Age</dt>
                <dd class="mt-1 text-sm text-gray-900">{{ $patient->age ?? '—' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Registered</dt>
                <dd class="mt-1 text-sm text-gray-900">{{ $patient->created_at->format('d M Y') }}</dd>
            </div>

            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Visits</dt>
                <dd class="mt-1 text-sm text-gray-900">{{ $visits->total() }}</dd>
            </div>

            <div class="sm:col-span-2 lg:col-span-4">
                <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Allergies</dt>
                <dd class="mt-1 whitespace-pre-line text-sm text-gray-900">{{ $patient->allergies ?? 'None recorded' }}</dd>
            </div>
        </dl>
    </x-ui.card>

    <x-ui.card>
        <x-slot:header>Visit history</x-slot:header>

        @if ($visits->isEmpty())
            <x-ui.empty-state
                title="No visits yet"
                description="This patient has not been registered for a visit."
            />
        @else
            <x-ui.table>
                <x-slot:head>
                    <x-ui.th>Date</x-ui.th>
                    <x-ui.th>Complaint</x-ui.th>
                    <x-ui.th>Diagnosis</x-ui.th>
                    <x-ui.th>Status</x-ui.th>
                    <x-ui.th align="right">Actions</x-ui.th>
                </x-slot:head>

                @foreach ($visits as $visit)
                    <tr class="hover:bg-gray-50">
                        <x-ui.td>{{ $visit->visit_date->format('d M Y') }}</x-ui.td>
                        <x-ui.td class="max-w-xs whitespace-normal">{{ $visit->complaint ?? '—' }}</x-ui.td>
                        <x-ui.td class="max-w-xs whitespace-normal">{{ $visit->diagnosis ?? '—' }}</x-ui.td>
                        <x-ui.td>
                            <x-ui.badge :color="$visit->status->badgeColor()">{{ $visit->status->label() }}</x-ui.badge>
                        </x-ui.td>
                        <x-ui.td align="right">
                            @if ($visit->status === \App\Enums\VisitStatus::Finished)
                                <x-ui.button
                                    :href="route('visits.prescription', $visit)"
                                    variant="secondary"
                                    size="sm"
                                >
                                    Prescription
                                </x-ui.button>
                            @else
                                <span class="text-xs text-gray-400">&mdash;</span>
                            @endif
                        </x-ui.td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">
                {{ $visits->links() }}
            </div>
        @endif
    </x-ui.card>
</x-layout.app>

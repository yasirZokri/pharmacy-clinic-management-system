<x-layout.app>
    <x-ui.page-header title="Doctor" subtitle="Today's queue and consultations" />

    @if ($finishedVisit)
        <x-ui.card class="mb-6 border-primary-200">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold text-gray-900">Visit finished</p>
                    <p class="text-sm text-gray-500">{{ $finishedVisit->patient->name }}</p>
                </div>

                <x-ui.button :href="route('visits.paper', $finishedVisit)">
                    Print paper
                </x-ui.button>
            </div>
        </x-ui.card>
    @endif

    @if ($current)
        <x-ui.card class="mb-6 border-primary-200">
            <x-slot:header>Currently seeing</x-slot:header>

            <div class="flex flex-col gap-1">
                <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                    <a href="{{ route('patients.show', $current->patient) }}"
                       class="text-base font-semibold text-gray-900 hover:text-primary-700">
                        {{ $current->patient->name }}
                    </a>
                    <span class="text-sm text-gray-500">
                        {{ $current->patient->age ? $current->patient->age.' years' : 'Age unknown' }}
                        &middot; {{ $current->patient->phone ?? 'No phone' }}
                    </span>
                </div>

                <p class="mt-2 whitespace-pre-line text-sm text-gray-700">
                    {{ $current->complaint ?? 'No complaint recorded.' }}
                </p>
            </div>

            <form id="finish-visit-form" method="POST" action="{{ route('visits.finish', $current) }}" class="mt-4">
                @csrf

                <x-form.textarea
                    name="prescription_text"
                    label="Prescription"
                    rows="5"
                    :value="$current->prescription_text"
                    hint="Free text. This never changes stock or sales."
                    required
                />

                <div class="mt-4 flex flex-wrap gap-2">
                    <x-ui.button type="button" @click="$dispatch('open-modal', 'finish-payment')">
                        Finish visit
                    </x-ui.button>
                    <x-ui.button :href="route('patients.show', $current->patient)" variant="secondary">
                        Open patient record
                    </x-ui.button>
                </div>
            </form>

            <x-ui.payment-modal
                name="finish-payment"
                title="Consultation payment"
                :total="(float) config('pharmacy.consultation_fee', 0)"
                :action="route('visits.finish', $current)"
                form-id="finish-visit-form"
                :patient="$current->patient"
                :editable-total="true"
                total-name="consultation_fee"
                total-label="Consultation fee"
                submit-label="Finish visit"
                :show="$errors->any()"
            />
        </x-ui.card>
    @endif

    @if ($next)
        <x-ui.card class="mb-6">
            <x-slot:header>Next patient</x-slot:header>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Patient</p>
                    <a href="{{ route('patients.show', $next->patient) }}"
                       class="mt-1 block text-base font-semibold text-gray-900 hover:text-primary-700">
                        {{ $next->patient->name }}
                    </a>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Age</p>
                    <p class="mt-1 text-sm text-gray-900">{{ $next->patient->age ?? '—' }}</p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Phone</p>
                    <p class="mt-1 text-sm text-gray-900">{{ $next->patient->phone ?? '—' }}</p>
                </div>
            </div>

            <div class="mt-4 rounded-md bg-gray-50 p-3">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Complaint</p>
                <p class="mt-1 whitespace-pre-line text-sm text-gray-700">{{ $next->complaint ?? 'No complaint recorded.' }}</p>
            </div>

            <div class="mt-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Previous visits</p>

                @forelse ($previousVisits as $visit)
                    <div class="mt-2 border-l-2 border-gray-200 pl-3">
                        <p class="text-sm font-medium text-gray-900">{{ $visit->visit_date->format('d M Y') }}</p>
                        <p class="text-sm text-gray-600">{{ $visit->diagnosis ?? 'No diagnosis recorded.' }}</p>

                        @if ($visit->prescription_text)
                            <p class="text-sm text-gray-500">
                                {{ \Illuminate\Support\Str::limit($visit->prescription_text, 120) }}
                            </p>
                        @endif

                        <x-ui.button :href="route('visits.paper', $visit)" variant="secondary" size="sm" class="mt-2">
                            Print
                        </x-ui.button>
                    </div>
                @empty
                    <p class="mt-2 text-sm text-gray-500">This is the patient's first visit.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('visits.start', $next) }}" class="mt-4">
                @csrf

                <x-ui.button type="submit" :disabled="$current !== null">Start visit</x-ui.button>

                @if ($current)
                    <p class="mt-2 text-sm text-amber-700">
                        Finish the current visit before starting the next patient.
                    </p>
                @endif
            </form>
        </x-ui.card>
    @elseif (! $current)
        <x-ui.card class="mb-6">
            <x-ui.empty-state
                title="No patients waiting"
                description="Register a visit from the Patients page to bring the next patient in."
            />
        </x-ui.card>
    @endif

    <x-ui.card>
        <x-slot:header>Waiting queue</x-slot:header>

        @if ($current)
            <p class="mb-4 text-sm font-medium text-amber-700">
                Finish the current visit to start another patient.
            </p>
        @endif

        @if ($waiting->isEmpty())
            <x-ui.empty-state title="The queue is empty" description="Patients registered today will appear here." />
        @else
            <x-ui.table>
                <x-slot:head>
                    <x-ui.th>#</x-ui.th>
                    <x-ui.th>Arrived</x-ui.th>
                    <x-ui.th>Patient</x-ui.th>
                    <x-ui.th>Complaint</x-ui.th>
                    <x-ui.th>Status</x-ui.th>
                    <x-ui.th align="right">Actions</x-ui.th>
                </x-slot:head>

                @foreach ($waiting as $visit)
                    <tr class="hover:bg-gray-50">
                        <x-ui.td>{{ $loop->iteration }}</x-ui.td>
                        <x-ui.td>{{ $visit->created_at->format('H:i') }}</x-ui.td>
                        <x-ui.td class="font-medium text-gray-900">{{ $visit->patient->name }}</x-ui.td>
                        <x-ui.td class="max-w-xs whitespace-normal">{{ $visit->complaint ?? '—' }}</x-ui.td>
                        <x-ui.td>
                            <x-ui.badge :color="$visit->status->badgeColor()">{{ $visit->status->label() }}</x-ui.badge>
                        </x-ui.td>
                        <x-ui.td align="right">
                            <div class="flex justify-end gap-2">
                                <form method="POST" action="{{ route('visits.start', $visit) }}">
                                    @csrf

                                    <x-ui.button type="submit" size="sm" :disabled="$current !== null">Start</x-ui.button>
                                </form>

                                <x-ui.confirm-button
                                    :action="route('visits.cancel', $visit)"
                                    method="DELETE"
                                    message="Cancel this waiting visit?"
                                >
                                    Cancel
                                </x-ui.confirm-button>
                            </div>
                        </x-ui.td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
</x-layout.app>

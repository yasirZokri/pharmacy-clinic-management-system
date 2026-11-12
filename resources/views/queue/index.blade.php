<x-layout.app>
    <x-ui.page-header title="Queue" subtitle="Today's patients ordered by arrival time" />

    <x-ui.card class="mb-6">
        <x-slot:header>Register a visit</x-slot:header>

        <form method="POST" action="{{ route('queue.store') }}"
              x-data="{ mode: '{{ old('patient_name') && ! old('patient_id') ? 'new' : 'existing' }}', query: '' }">
            @csrf

            <div class="mb-4 inline-flex rounded-md border border-gray-300 bg-white p-1 text-sm">
                <button type="button" @click="mode = 'existing'"
                        :class="mode === 'existing' ? 'bg-primary-600 text-white' : 'text-gray-600 hover:text-gray-900'"
                        class="rounded px-3 py-1.5 font-medium">
                    Existing patient
                </button>

                <button type="button" @click="mode = 'new'"
                        :class="mode === 'new' ? 'bg-primary-600 text-white' : 'text-gray-600 hover:text-gray-900'"
                        class="rounded px-3 py-1.5 font-medium">
                    New patient
                </button>
            </div>

            <div x-show="mode === 'existing'" x-cloak>
                <label for="patient-search" class="block text-sm font-medium text-gray-700">Find patient</label>

                <input id="patient-search" type="search" x-model="query" placeholder="Type a name or phone number..."
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 sm:text-sm">

                <div class="mt-2 max-h-56 divide-y divide-gray-100 overflow-y-auto rounded-md border border-gray-200 bg-white">
                    @forelse ($patients as $patient)
                        <label class="flex cursor-pointer items-center justify-between gap-3 px-3 py-2 hover:bg-gray-50"
                               data-search="{{ strtolower($patient->name.' '.($patient->phone ?? '')) }}"
                               x-show="$el.dataset.search.includes(query.toLowerCase())">
                            <span class="flex items-center gap-2">
                                <input type="radio" name="patient_id" value="{{ $patient->id }}"
                                       @checked((string) old('patient_id') === (string) $patient->id)
                                       :disabled="mode !== 'existing'"
                                       class="border-gray-300 text-primary-600 focus:ring-primary-500">
                                <span class="text-sm font-medium text-gray-900">{{ $patient->name }}</span>
                            </span>
                            <span class="text-xs text-gray-500">{{ $patient->phone ?? '—' }}</span>
                        </label>
                    @empty
                        <p class="px-3 py-6 text-center text-sm text-gray-500">
                            No patients yet. Use "New patient" to register one.
                        </p>
                    @endforelse
                </div>

                @error('patient_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div x-show="mode === 'new'" x-cloak class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-form.field name="patient_name" label="Full name" :value="old('patient_name')"
                                  x-bind:disabled="mode !== 'new'" />
                </div>

                <x-form.field name="patient_phone" label="Phone" :value="old('patient_phone')"
                              x-bind:disabled="mode !== 'new'" />
                <x-form.field name="patient_age" label="Age" type="number" min="0" max="120" :value="old('patient_age')"
                              x-bind:disabled="mode !== 'new'" />
            </div>

            <div class="mt-4">
                <x-form.textarea name="complaint" label="Complaint" rows="3" :value="old('complaint')"
                                 hint="What does the patient complain about?" />
            </div>

            <div class="mt-4">
                <x-ui.button type="submit">Register visit</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <x-ui.card>
        <x-slot:header>Today's visits</x-slot:header>

        @if ($visits->isEmpty())
            <x-ui.empty-state
                title="No visits today"
                description="Register a visit above to add the first patient to today's queue."
            />
        @else
            <x-ui.table>
                <x-slot:head>
                    <x-ui.th>Time</x-ui.th>
                    <x-ui.th>Patient</x-ui.th>
                    <x-ui.th>Phone</x-ui.th>
                    <x-ui.th>Complaint</x-ui.th>
                    <x-ui.th>Status</x-ui.th>
                    <x-ui.th align="right">Actions</x-ui.th>
                </x-slot:head>

                @foreach ($visits as $visit)
                    <tr class="hover:bg-gray-50">
                        <x-ui.td>{{ $visit->created_at->format('H:i') }}</x-ui.td>
                        <x-ui.td class="font-medium text-gray-900">
                            <a href="{{ route('patients.show', $visit->patient) }}" class="hover:text-primary-700">
                                {{ $visit->patient->name }}
                            </a>
                        </x-ui.td>
                        <x-ui.td>{{ $visit->patient->phone ?? '—' }}</x-ui.td>
                        <x-ui.td class="max-w-xs whitespace-normal">{{ $visit->complaint ?? '—' }}</x-ui.td>
                        <x-ui.td>
                            <x-ui.badge :color="$visit->status->badgeColor()">{{ $visit->status->label() }}</x-ui.badge>
                        </x-ui.td>
                        <x-ui.td align="right">
                            @if ($visit->status === \App\Enums\VisitStatus::InProgress && $visit->doctor_id === null)
                                <x-ui.confirm-button
                                    :action="route('queue.cancel', $visit)"
                                    method="DELETE"
                                    message="Cancel this waiting visit?"
                                >
                                    Cancel
                                </x-ui.confirm-button>
                            @else
                                <span class="text-xs text-gray-400">&mdash;</span>
                            @endif
                        </x-ui.td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
</x-layout.app>

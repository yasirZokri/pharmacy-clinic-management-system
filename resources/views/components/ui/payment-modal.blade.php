@props([
    'name',
    'title',
    'total' => 0,
    'action',
    'formId' => null,
    'patient' => null,
    'submitLabel' => 'Confirm',
    'show' => false,
    'editableTotal' => false,
    'totalName' => 'amount',
    'totalLabel' => 'Total',
])

@php
    $patientData = $patient ? $patient->only(['id', 'name', 'phone']) : null;
    $initialTotal = (float) old($editableTotal ? $totalName : 'amount', $total);
@endphp

<div
    x-data="{
        mode: @js(old('payment_status', 'paid')),
        total: Number(@js($initialTotal)),
        paidNow: Number(@js((float) old('paid_now', 0))),
        currency: @js(config('pharmacy.currency.symbol')),
        patient: @js($patientData),
        locked: @js($patientData !== null),
        query: '',
        results: [],
        loading: false,
        requestId: 0,
        showAdd: false,
        newName: '',
        newPhone: '',
        adding: false,
        addErrors: {},
        money(value) {
            return this.currency + new Intl.NumberFormat('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            }).format(Number(value || 0));
        },
        remaining() {
            return Math.max(0, Number(this.total || 0) - Number(this.paidNow || 0));
        },
        searchPatients() {
            const term = this.query.trim();

            if (term === '') {
                this.results = [];
                this.loading = false;

                return;
            }

            const requestId = ++this.requestId;
            this.loading = true;

            fetch(@js(route('patients.suggest')) + '?search=' + encodeURIComponent(term), {
                headers: { Accept: 'application/json' },
            })
                .then((response) => response.json())
                .then((data) => {
                    if (requestId !== this.requestId) {
                        return;
                    }

                    this.results = data.suggestions || [];
                })
                .catch(() => {
                    if (requestId === this.requestId) {
                        this.results = [];
                    }
                })
                .finally(() => {
                    if (requestId === this.requestId) {
                        this.loading = false;
                    }
                });
        },
        choosePatient(patient) {
            this.patient = patient;
            this.query = '';
            this.results = [];
        },
        addPatient() {
            this.adding = true;
            this.addErrors = {};

            fetch(@js(route('patients.quick-store')), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify({ name: this.newName, phone: this.newPhone }),
            })
                .then(async (response) => {
                    const data = await response.json();

                    if (! response.ok) {
                        this.addErrors = data.errors || { name: [data.message || 'Could not add the patient.'] };

                        return;
                    }

                    this.patient = data.patient;
                    this.showAdd = false;
                    this.newName = '';
                    this.newPhone = '';
                })
                .catch(() => {
                    this.addErrors = { name: ['Could not add the patient.'] };
                })
                .finally(() => {
                    this.adding = false;
                });
        },
    }"
    x-on:payment-total.window="if ($event.detail.name === '{{ $name }}') { total = Number($event.detail.total || 0); }"
>
    <x-modal :name="$name" :show="$show" maxWidth="lg">
        <div class="p-6">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">{{ $title }}</h2>
                <p class="mt-1 text-sm text-gray-500">Payment is collected after the service.</p>
            </div>

            <div class="mt-4 rounded-md bg-primary-50 p-4">
                @if ($editableTotal)
                    <label for="{{ $name }}-total" class="block text-sm font-medium text-gray-700">
                        {{ $totalLabel }}
                    </label>
                    <input
                        id="{{ $name }}-total"
                        type="number"
                        step="0.01"
                        min="0"
                        name="{{ $totalName }}"
                        form="{{ $formId }}"
                        x-model.number="total"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 sm:text-sm"
                    >
                @else
                    <p class="text-sm text-gray-600">{{ $totalLabel }}</p>
                    <p class="mt-1 text-2xl font-semibold text-primary-700" x-text="money(total)"></p>
                @endif

                <p class="mt-3 text-sm text-gray-600">
                    Patient:
                    <span class="font-medium text-gray-900" x-text="patient ? patient.name : 'Not selected'"></span>
                </p>
            </div>

            <div class="mt-5 grid gap-2 sm:grid-cols-2">
                <label
                    class="flex cursor-pointer items-center gap-2 rounded-md border p-3 text-sm"
                    :class="mode === 'paid' ? 'border-primary-500 bg-primary-50' : 'border-gray-200'"
                >
                    <input type="radio" name="payment_status" value="paid" form="{{ $formId }}" x-model="mode">
                    <span>
                        <span class="block font-medium text-gray-900">Paid</span>
                        <span class="text-xs text-gray-500">Paid in full now</span>
                    </span>
                </label>

                <label
                    class="flex cursor-pointer items-center gap-2 rounded-md border p-3 text-sm"
                    :class="mode === 'credit' ? 'border-primary-500 bg-primary-50' : 'border-gray-200'"
                >
                    <input type="radio" name="payment_status" value="credit" form="{{ $formId }}" x-model="mode">
                    <span>
                        <span class="block font-medium text-gray-900">On credit</span>
                        <span class="text-xs text-gray-500">Leave a debt</span>
                    </span>
                </label>
            </div>

            <div x-show="mode === 'credit'" x-cloak class="mt-4 space-y-4">
                <div>
                    <label for="{{ $name }}-paid-now" class="block text-sm font-medium text-gray-700">
                        Paid now
                    </label>
                    <input
                        id="{{ $name }}-paid-now"
                        type="number"
                        step="0.01"
                        min="0"
                        :max="Math.max(0, Number(total || 0) - 0.01)"
                        name="paid_now"
                        form="{{ $formId }}"
                        x-model.number="paidNow"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 sm:text-sm"
                    >
                    <p class="mt-1 text-xs text-gray-500">
                        Remaining debt:
                        <span class="font-medium text-red-600" x-text="money(remaining())"></span>
                    </p>
                </div>

                <div x-show="! patient" class="space-y-2">
                    <label for="{{ $name }}-patient" class="block text-sm font-medium text-gray-700">
                        Patient
                    </label>

                    <div class="relative" @click.outside="results = []">
                        <input
                            id="{{ $name }}-patient"
                            type="search"
                            x-model="query"
                            @input.debounce.200ms="searchPatients()"
                            placeholder="Search patient by name or phone"
                            autocomplete="off"
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 sm:text-sm"
                        >

                        <div
                            x-show="results.length > 0 || loading"
                            x-cloak
                            class="absolute z-50 mt-1 w-full overflow-hidden rounded-md border border-gray-200 bg-white shadow-lg"
                        >
                            <template x-for="result in results" :key="result.id">
                                <button
                                    type="button"
                                    @click="choosePatient(result)"
                                    class="flex w-full items-center justify-between gap-3 px-4 py-2 text-left text-sm hover:bg-primary-50"
                                >
                                    <span class="font-medium text-gray-900" x-text="result.name"></span>
                                    <span class="text-xs text-gray-500" x-text="result.phone || 'No phone'"></span>
                                </button>
                            </template>

                            <p x-show="loading" class="px-4 py-3 text-sm text-gray-500">Searching&hellip;</p>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="text-sm font-medium text-primary-700 hover:text-primary-800"
                        @click="showAdd = ! showAdd"
                    >
                        Add new patient
                    </button>

                    <div x-show="showAdd" x-cloak class="space-y-2 rounded-md border border-gray-200 p-3">
                        <input
                            type="text"
                            x-model="newName"
                            placeholder="Full name"
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 sm:text-sm"
                        >
                        <p x-show="addErrors.name" class="text-xs text-red-600" x-text="addErrors.name ? addErrors.name[0] : ''"></p>

                        <input
                            type="text"
                            x-model="newPhone"
                            placeholder="Phone (optional)"
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 sm:text-sm"
                        >
                        <p x-show="addErrors.phone" class="text-xs text-red-600" x-text="addErrors.phone ? addErrors.phone[0] : ''"></p>

                        <x-ui.button type="button" size="sm" variant="secondary" x-bind:disabled="adding" @click="addPatient()">
                            Create patient
                        </x-ui.button>
                    </div>
                </div>

                <div x-show="patient && ! locked" x-cloak class="flex items-center justify-between rounded-md border border-gray-200 p-3 text-sm">
                    <span>
                        Selected patient:
                        <span class="font-medium text-gray-900" x-text="patient ? patient.name : ''"></span>
                    </span>

                    <button type="button" class="text-sm font-medium text-primary-700 hover:text-primary-800" @click="patient = null">
                        Change
                    </button>
                </div>
            </div>

            <input type="hidden" name="patient_id" form="{{ $formId }}" :value="patient ? patient.id : ''">

            <div class="mt-6 flex justify-end gap-2">
                <x-ui.button type="button" variant="secondary" @click="$dispatch('close-modal', '{{ $name }}')">
                    Cancel
                </x-ui.button>
                <x-ui.button type="submit" variant="success" :form="$formId" :formaction="$action">
                    {{ $submitLabel }}
                </x-ui.button>
            </div>
        </div>
    </x-modal>
</div>

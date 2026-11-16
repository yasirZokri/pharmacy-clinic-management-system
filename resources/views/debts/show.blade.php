<x-layout.app>
    <div
        x-data="{
            paymentDebt: null,
            paymentRemaining: 0,
            money(value) {
                return @js(config('pharmacy.currency.symbol')) + new Intl.NumberFormat('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                }).format(Number(value || 0));
            },
        }"
    >
        <x-ui.page-header :title="$patient->name" subtitle="Debts and payment history">
            <x-slot:actions>
                <x-ui.button :href="route('debts.index')" variant="secondary">Back to debts</x-ui.button>
                <x-ui.button :href="route('patients.show', $patient)" variant="secondary">Patient record</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>

        @if ($errors->any())
            <x-ui.alert variant="error" :message="$errors->first()" />
        @endif

        <div class="mb-6 grid gap-4 sm:grid-cols-3">
            <x-ui.stat-card label="Outstanding balance">
                <span class="text-red-600"><x-ui.money :amount="$totalRemaining" /></span>
            </x-ui.stat-card>

            <x-ui.stat-card label="Open debts">
                {{ $openDebtsCount }}
            </x-ui.stat-card>

            <x-ui.stat-card label="Phone">
                {{ $patient->phone ?? '—' }}
            </x-ui.stat-card>
        </div>

        @forelse ($debts as $debt)
            <x-ui.card class="mb-6">
                <x-slot:header>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge color="gray">{{ $debt->source->label() }}</x-ui.badge>
                            <span>{{ $debt->created_at->format('d M Y') }}</span>

                            @if ($debt->visit)
                                <span class="text-xs font-normal text-gray-500">
                                    Visit on {{ $debt->visit->visit_date->format('d M Y') }}
                                </span>
                            @endif

                            @if ($debt->sale)
                                <span class="text-xs font-normal text-gray-500">Sale #{{ $debt->sale_id }}</span>
                            @endif
                        </div>

                        <x-ui.badge :color="$debt->status->badgeColor()">{{ $debt->status->label() }}</x-ui.badge>
                    </div>
                </x-slot:header>

                <dl class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900"><x-ui.money :amount="$debt->amount" /></dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Paid</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900"><x-ui.money :amount="$debt->paid_amount" /></dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Remaining</dt>
                        <dd class="mt-1 text-sm font-semibold {{ $debt->remaining > 0 ? 'text-red-600' : 'text-primary-700' }}">
                            <x-ui.money :amount="$debt->remaining" />
                        </dd>
                    </div>
                </dl>

                @if ($debt->sale)
                    <div class="mt-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Items sold</p>

                        <ul class="mt-1 space-y-1 text-sm text-gray-700">
                            @foreach ($debt->sale->items as $item)
                                <li>
                                    {{ $item->quantity }} &times; {{ $item->product?->name ?? 'Product removed' }}
                                    &mdash; <x-ui.money :amount="$item->line_total" />
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($debt->visit && $debt->visit->diagnosis)
                    <div class="mt-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Diagnosis</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-gray-700">{{ $debt->visit->diagnosis }}</p>
                    </div>
                @endif

                <div class="mt-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Payment history</p>

                    @if ($debt->payments->isEmpty())
                        <p class="mt-1 text-sm text-gray-500">No payments recorded yet.</p>
                    @else
                        <x-ui.table class="mt-2">
                            <x-slot:head>
                                <x-ui.th>Date</x-ui.th>
                                <x-ui.th align="right">Amount</x-ui.th>
                                <x-ui.th>Recorded by</x-ui.th>
                                <x-ui.th>Note</x-ui.th>
                            </x-slot:head>

                            @foreach ($debt->payments->sortByDesc('paid_at') as $payment)
                                <tr>
                                    <x-ui.td>{{ $payment->paid_at->format('d M Y H:i') }}</x-ui.td>
                                    <x-ui.td align="right"><x-ui.money :amount="$payment->amount" /></x-ui.td>
                                    <x-ui.td>{{ $payment->user?->name ?? '—' }}</x-ui.td>
                                    <x-ui.td class="max-w-xs whitespace-normal">{{ $payment->note ?? '—' }}</x-ui.td>
                                </tr>
                            @endforeach
                        </x-ui.table>
                    @endif
                </div>

                @if ($debt->remaining > 0)
                    <div class="mt-4">
                        <x-ui.button
                            type="button"
                            size="sm"
                            @click="paymentDebt = {{ $debt->id }}; paymentRemaining = {{ $debt->remaining }}; $dispatch('open-modal', 'record-debt-payment')"
                        >
                            Record payment
                        </x-ui.button>
                    </div>
                @endif
            </x-ui.card>
        @empty
            <x-ui.card>
                <x-ui.empty-state title="No debts" description="This patient has no debts recorded." />
            </x-ui.card>
        @endforelse

        @if ($debts->hasPages())
            <div class="mt-4">
                {{ $debts->links() }}
            </div>
        @endif

        <x-modal name="record-debt-payment" maxWidth="md">
            <form method="POST" :action="'{{ url('debts') }}/' + paymentDebt + '/payments'">
                @csrf

                <div class="p-6">
                    <h2 class="text-lg font-semibold text-gray-900">Record debt payment</h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Remaining on this debt:
                        <span class="font-medium text-gray-900" x-text="money(paymentRemaining)"></span>
                    </p>

                    <div class="mt-4 space-y-4">
                        <x-form.field
                            name="amount"
                            label="Amount"
                            type="number"
                            step="0.01"
                            min="0.01"
                            x-bind:max="paymentRemaining"
                            required
                        />

                        <x-form.field name="note" label="Note" hint="Optional." />
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t border-gray-100 bg-gray-50 px-6 py-3">
                    <x-ui.button type="button" variant="secondary" @click="$dispatch('close-modal', 'record-debt-payment')">
                        Cancel
                    </x-ui.button>

                    <x-ui.button type="submit" variant="success">Record payment</x-ui.button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layout.app>

@php($totalRemaining = $batches->sum('quantity_remaining'))

<x-layout.app>
    <x-ui.page-header :title="$product->name" :subtitle="'Units per pack: '.$product->units_per_pack.' · Current stock: '.(int) $product->current_stock.' units · Reorder level: '.$product->reorder_level">
        @if ($product->isLowStockNow())
            <x-slot:badge><x-ui.badge color="amber">Low stock</x-ui.badge></x-slot:badge>
        @endif

        <x-slot:actions>
            <x-ui.button :href="route('products.batches.index', $showEmpty ? ['product' => $product] : ['product' => $product, 'show_empty' => 1])" variant="secondary">
                {{ $showEmpty ? 'Hide empty batches' : 'Show empty batches' }}
            </x-ui.button>

            @if ($totalRemaining > 0)
                <x-ui.discard-button
                    name="discard-all-stock"
                    :action="route('products.discard-stock', $product)"
                    title="Discard all stock"
                    :warning="'This will remove the full remaining stock for '.$product->name.': '.$totalRemaining.' units.'"
                    label="Discard all stock"
                    default-reason="damaged"
                />
            @endif

            <x-ui.button :href="route('products.index')" variant="secondary">Back to products</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-ui.card>
                <x-slot:header>Batches</x-slot:header>

                @if ($batches->isEmpty())
                    <x-ui.empty-state title="No batches yet" description="Receive stock to create the first batch." />
                @else
                    <x-ui.table>
                        <x-slot:head>
                            <x-ui.th>Received</x-ui.th>
                            <x-ui.th>Expiry</x-ui.th>
                            <x-ui.th align="right">Received qty</x-ui.th>
                            <x-ui.th align="right">Remaining</x-ui.th>
                            <x-ui.th>Status</x-ui.th>
                            <x-ui.th align="right">Actions</x-ui.th>
                        </x-slot:head>

                        @foreach ($batches as $batch)
                            <tr class="hover:bg-gray-50">
                                <x-ui.td>{{ $batch->received_at->format('Y-m-d') }}</x-ui.td>
                                <x-ui.td>{{ $batch->expiry_date->format('Y-m-d') }}</x-ui.td>
                                <x-ui.td align="right">{{ $batch->quantity_received }}</x-ui.td>
                                <x-ui.td align="right">{{ $batch->quantity_remaining }}</x-ui.td>
                                <x-ui.td>
                                    @switch($batch->stockStatus())
                                        @case('expired')
                                            <x-ui.badge color="red" dot>Expired</x-ui.badge>
                                            @break
                                        @case('near_expiry')
                                            <x-ui.badge color="amber" dot>Near expiry</x-ui.badge>
                                            @break
                                        @case('empty')
                                            <x-ui.badge color="gray" dot>Empty</x-ui.badge>
                                            @break
                                        @default
                                            <x-ui.badge color="green" dot>OK</x-ui.badge>
                                    @endswitch
                                </x-ui.td>
                                <x-ui.td align="right">
                                    <div class="flex justify-end gap-2">
                                        @if ($batch->quantity_remaining > 0)
                                            <x-ui.button type="button" variant="danger" size="sm" x-data="{}"
                                                         @click="$dispatch('open-modal', 'write-off-{{ $batch->id }}')">
                                                Write off
                                            </x-ui.button>
                                        @endif

                                        @if ($batch->isUnused())
                                            <x-ui.confirm-button
                                                :action="route('batches.destroy', $batch)"
                                                method="DELETE"
                                                message="Delete this mistaken batch?"
                                            >
                                                Delete
                                            </x-ui.confirm-button>
                                        @endif
                                    </div>
                                </x-ui.td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                @endif
            </x-ui.card>
        </div>

        <div>
            <x-ui.card>
                <x-slot:header>Receive stock</x-slot:header>

                <form method="POST" action="{{ route('products.batches.store', $product) }}"
                      x-data="{ packs: {{ (int) old('packs', 1) }} }">
                    @csrf

                    <div class="space-y-4">
                        <div>
                            <x-form.field name="packs" label="Packs received" type="number" min="1" required x-model.number="packs" />
                            <p class="mt-1 text-xs text-gray-500">
                                Total units:
                                <span class="font-medium text-gray-700" x-text="packs * {{ $product->units_per_pack }}"></span>
                            </p>
                        </div>

                        <x-form.field name="expiry_month" label="Expiry month" type="month" :value="old('expiry_month')" required />
                        <x-form.field name="received_at" label="Received date" type="date" :value="old('received_at', today()->toDateString())" required />
                    </div>

                    <div class="mt-4">
                        <x-ui.button type="submit">Receive stock</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        </div>
    </div>

    @foreach ($batches as $batch)
        @if ($batch->quantity_remaining > 0)
            <x-modal :name="'write-off-'.$batch->id" maxWidth="md">
                <form method="POST" action="{{ route('batches.write-off', $batch) }}" class="p-6"
                      x-data="{ quantity: {{ (int) old('quantity', 1) }} }"
                      @submit="if (! confirm('Write off stock from this batch?')) { $event.preventDefault() }">
                    @csrf

                    <h2 class="text-lg font-semibold text-gray-900">Write off stock</h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Expiry {{ $batch->expiry_date->format('Y-m-d') }} · {{ $batch->quantity_remaining }} units remaining
                    </p>

                    <div class="mt-4 space-y-4">
                        <x-form.select name="type" label="Reason" :options="['damaged' => 'Damaged', 'expired' => 'Expired', 'other' => 'Other']" required />
                        <x-form.field name="quantity" label="Quantity" type="number" min="1" :max="$batch->quantity_remaining" x-model.number="quantity" required />
                        <x-form.field name="note" label="Note" />
                    </div>

                    <div class="mt-6 space-y-2">
                        <x-ui.button type="submit" name="all" value="1" formnovalidate size="lg" class="w-full">
                            Write off all ({{ $batch->quantity_remaining }} units)
                        </x-ui.button>

                        <div class="flex justify-end gap-2">
                            <x-ui.button type="button" variant="secondary" @click="$dispatch('close-modal', 'write-off-{{ $batch->id }}')">
                                Cancel
                            </x-ui.button>
                            <x-ui.button type="submit" variant="danger">Write off</x-ui.button>
                        </div>
                    </div>
                </form>
            </x-modal>
        @endif
    @endforeach
</x-layout.app>

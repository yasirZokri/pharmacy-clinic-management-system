<x-layout.app>
    <x-ui.page-header title="Stock" subtitle="Monitor low stock, near expiry and expired batches" />

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <a href="{{ route('stock.index', ['filter' => 'low']) }}" class="block">
            <x-ui.card class="transition hover:border-primary-300">
                <p class="text-sm text-gray-500">Low stock</p>
                <p class="mt-1 text-2xl font-semibold text-amber-600">{{ $counts['low'] }}</p>
            </x-ui.card>
        </a>

        <a href="{{ route('stock.index', ['filter' => 'near-expiry']) }}" class="block">
            <x-ui.card class="transition hover:border-primary-300">
                <p class="text-sm text-gray-500">Near expiry</p>
                <p class="mt-1 text-2xl font-semibold text-amber-600">{{ $counts['near_expiry'] }}</p>
            </x-ui.card>
        </a>

        <a href="{{ route('stock.index', ['filter' => 'expired']) }}" class="block">
            <x-ui.card class="transition hover:border-primary-300">
                <p class="text-sm text-gray-500">Expired</p>
                <p class="mt-1 text-2xl font-semibold text-red-600">{{ $counts['expired'] }}</p>
            </x-ui.card>
        </a>
    </div>

    <x-ui.card>
        <div class="mb-4 flex flex-wrap gap-2">
            @foreach (['all' => 'All', 'low' => 'Low stock', 'near-expiry' => 'Near expiry', 'expired' => 'Expired'] as $value => $label)
                <x-ui.button
                    :href="route('stock.index', $value === 'all' ? [] : ['filter' => $value])"
                    :variant="$filter === $value ? 'primary' : 'secondary'"
                    size="sm"
                >
                    {{ $label }}
                </x-ui.button>
            @endforeach

            @if ($filter === 'expired' && $expiredSummary['batches'] > 0)
                <x-ui.discard-button
                    name="discard-expired-stock"
                    :action="route('stock.discard-expired')"
                    title="Discard all expired stock"
                    :warning="'This will remove '.$expiredSummary['quantity'].' units from '.$expiredSummary['batches'].' expired batches that still have stock.'"
                    label="Discard all expired"
                    default-reason="expired"
                />
            @endif
        </div>

        @if ($products->isEmpty())
            <x-ui.empty-state title="No products match this filter" description="Try another stock filter." />
        @else
            <x-ui.table>
                <x-slot:head>
                    <x-ui.th>Name</x-ui.th>
                    <x-ui.th align="right">Current stock</x-ui.th>
                    <x-ui.th align="right">Reorder level</x-ui.th>
                    <x-ui.th>Nearest expiry</x-ui.th>
                    <x-ui.th>Status</x-ui.th>
                    <x-ui.th align="right">Actions</x-ui.th>
                </x-slot:head>

                @foreach ($products as $product)
                    <tr class="hover:bg-gray-50">
                        <x-ui.td class="font-medium text-gray-900">{{ $product->name }}</x-ui.td>
                        <x-ui.td align="right">{{ $product->currentStock() }}</x-ui.td>
                        <x-ui.td align="right">{{ $product->reorder_level }}</x-ui.td>
                        <x-ui.td>{{ $product->nearest_expiry ?? '—' }}</x-ui.td>
                        <x-ui.td>
                            <div class="flex flex-wrap gap-1">
                                @foreach ($product->statusBadges() as $badge)
                                    <x-ui.badge :color="$badge['color']">{{ $badge['label'] }}</x-ui.badge>
                                @endforeach
                            </div>
                        </x-ui.td>
                        <x-ui.td align="right">
                            <x-ui.button :href="route('products.batches.index', $product)" variant="secondary" size="sm">
                                Batches
                            </x-ui.button>
                        </x-ui.td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">
                {{ $products->links() }}
            </div>
        @endif
    </x-ui.card>
</x-layout.app>

<x-layout.app>
    <x-ui.page-header title="Dashboard" subtitle="Today's activity and what needs attention" />

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-ui.stat-card label="Today's sales">
            <x-ui.money :amount="$stats['sales_total']" />
        </x-ui.stat-card>

        <x-ui.stat-card label="Sales count today">
            {{ $stats['sales_count'] }}
        </x-ui.stat-card>

        <x-ui.stat-card label="Patients waiting" :hint="$stats['in_progress'] > 0 ? $stats['in_progress'].' visit in progress' : 'No visit in progress'">
            {{ $stats['waiting'] }}
        </x-ui.stat-card>

        <x-ui.stat-card label="Low stock">
            {{ $stats['low_stock'] }}
        </x-ui.stat-card>

        <x-ui.stat-card label="Near expiry">
            {{ $stats['near_expiry'] }}
        </x-ui.stat-card>

        <x-ui.stat-card label="Expired">
            {{ $stats['expired'] }}
        </x-ui.stat-card>
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <x-ui.card>
            <x-slot:header>
                <div class="flex items-center justify-between gap-2">
                    <span>Low stock</span>
                    <a href="{{ route('stock.index', ['filter' => 'low']) }}" class="text-xs font-medium text-primary-700 hover:underline">View all</a>
                </div>
            </x-slot:header>

            @if ($lowStock->isEmpty())
                <x-ui.empty-state title="Nothing needs attention" description="No products are at or below their reorder level." />
            @else
                <x-ui.table>
                    <x-slot:head>
                        <x-ui.th>Product</x-ui.th>
                        <x-ui.th align="right">Stock</x-ui.th>
                        <x-ui.th align="right">Reorder</x-ui.th>
                        <x-ui.th>Status</x-ui.th>
                    </x-slot:head>

                    @foreach ($lowStock as $product)
                        <tr>
                            <x-ui.td class="font-medium text-gray-900">{{ $product->name }}</x-ui.td>
                            <x-ui.td align="right">{{ $product->currentStock() }}</x-ui.td>
                            <x-ui.td align="right">{{ $product->reorder_level }}</x-ui.td>
                            <x-ui.td>
                                @if ($product->isOutOfStock())
                                    <x-ui.badge color="red">Out of stock</x-ui.badge>
                                @else
                                    <x-ui.badge color="amber">Low stock</x-ui.badge>
                                @endif
                            </x-ui.td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>

        <x-ui.card>
            <x-slot:header>
                <div class="flex items-center justify-between gap-2">
                    <span>Near expiry</span>
                    <a href="{{ route('stock.index', ['filter' => 'near-expiry']) }}" class="text-xs font-medium text-primary-700 hover:underline">View all</a>
                </div>
            </x-slot:header>

            @if ($nearExpiryBatches->isEmpty())
                <x-ui.empty-state title="Nothing needs attention" description="No batches are expiring soon." />
            @else
                <x-ui.table>
                    <x-slot:head>
                        <x-ui.th>Product</x-ui.th>
                        <x-ui.th>Expiry</x-ui.th>
                        <x-ui.th align="right">Remaining</x-ui.th>
                        <x-ui.th>Status</x-ui.th>
                    </x-slot:head>

                    @foreach ($nearExpiryBatches as $batch)
                        <tr>
                            <x-ui.td class="font-medium text-gray-900">{{ $batch->product->name }}</x-ui.td>
                            <x-ui.td>{{ $batch->expiry_date->format('d M Y') }}</x-ui.td>
                            <x-ui.td align="right">{{ $batch->quantity_remaining }}</x-ui.td>
                            <x-ui.td><x-ui.badge color="amber">Near expiry</x-ui.badge></x-ui.td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>

        <x-ui.card>
            <x-slot:header>
                <div class="flex items-center justify-between gap-2">
                    <span>Expired</span>
                    <a href="{{ route('stock.index', ['filter' => 'expired']) }}" class="text-xs font-medium text-primary-700 hover:underline">View all</a>
                </div>
            </x-slot:header>

            @if ($expiredBatches->isEmpty())
                <x-ui.empty-state title="Nothing needs attention" description="No expired batches still have stock." />
            @else
                <x-ui.table>
                    <x-slot:head>
                        <x-ui.th>Product</x-ui.th>
                        <x-ui.th>Expiry</x-ui.th>
                        <x-ui.th align="right">Remaining</x-ui.th>
                        <x-ui.th>Status</x-ui.th>
                    </x-slot:head>

                    @foreach ($expiredBatches as $batch)
                        <tr>
                            <x-ui.td class="font-medium text-gray-900">{{ $batch->product->name }}</x-ui.td>
                            <x-ui.td>{{ $batch->expiry_date->format('d M Y') }}</x-ui.td>
                            <x-ui.td align="right">{{ $batch->quantity_remaining }}</x-ui.td>
                            <x-ui.td><x-ui.badge color="red">Expired</x-ui.badge></x-ui.td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>
    </div>

    <x-ui.card>
        <x-slot:header>Quick actions</x-slot:header>

        <div class="flex flex-wrap gap-2">
            <x-ui.button :href="route('sales.create')">New sale</x-ui.button>
            <x-ui.button :href="route('patients.index')" variant="secondary">Patients</x-ui.button>
            <x-ui.button :href="route('doctor.index')" variant="secondary">Doctor screen</x-ui.button>
            <x-ui.button :href="route('products.index')" variant="secondary">Receive stock</x-ui.button>
        </div>
    </x-ui.card>
</x-layout.app>

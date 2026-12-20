<x-layout.app>
    <x-ui.page-header title="Products" subtitle="Manage medicines, prices and stock levels">
        <x-slot:actions>
            <x-ui.button :href="route('products.create')">Add product</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <div class="mb-4">
            <x-ui.search-suggest
                :endpoint="route('products.suggest')"
                :action="route('products.index')"
                mode="products"
                :value="$search"
                placeholder="Search products by name"
            />
        </div>

        @if ($products->isEmpty())
            <x-ui.empty-state
                :title="$search ? 'No matching products' : 'No products yet'"
                :description="$search ? 'Try a different name.' : 'Add your first medicine to start managing stock.'"
            >
                <x-slot:action>
                    <x-ui.button :href="route('products.create')">Add product</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <x-ui.table class="[&_th]:!px-2 [&_td]:!px-2">
                <x-slot:head>
                    <x-ui.th>Name</x-ui.th>
                    <x-ui.th>Sizes</x-ui.th>
                    <x-ui.th>Prices</x-ui.th>
                    <x-ui.th align="right">Stock</x-ui.th>
                    <x-ui.th>Status</x-ui.th>
                    <x-ui.th align="right" class="sticky right-0 z-10 border-l border-gray-200 bg-primary-50">Actions</x-ui.th>
                </x-slot:head>

                @foreach ($products as $product)
                    <tr class="hover:bg-gray-50">
                        <x-ui.td class="text-[16px] font-medium text-gray-900">{{ $product->name }}</x-ui.td>
                        <x-ui.td class="text-xm leading-tight">
                            <div><span class="text-gray-500">Pack</span> {{ $product->units_per_pack }}</div>
                            <div><span class="text-gray-500">Strip</span> {{ $product->units_per_strip ?? '-' }}</div>
                        </x-ui.td>
                        <x-ui.td class="text-xm leading-tight">
                            <div><span class="text-gray-500">Unit</span> <x-ui.money :amount="$product->unit_price" /></div>
                            <div><span class="text-gray-500">Strip</span> <x-ui.money :amount="$product->strip_price" /></div>
                            <div><span class="text-gray-500">Pack</span> <x-ui.money :amount="$product->pack_price" /></div>
                        </x-ui.td>
                        <x-ui.td align="right">{{ (int) $product->current_stock }}</x-ui.td>
                        <x-ui.td>
                            <div class="flex flex-wrap gap-1">
                                @foreach ($product->statusBadges() as $badge)
                                    <x-ui.badge :color="$badge['color']">{{ $badge['label'] }}</x-ui.badge>
                                @endforeach
                            </div>
                        </x-ui.td>
                        <x-ui.td align="right" class="sticky right-0 z-10 border-l border-gray-200 bg-white">
                            <div class="flex justify-end gap-1 whitespace-nowrap">
                                <x-ui.button :href="route('products.batches.index', $product)" variant="secondary" size="sm" class="!px-2">
                                    Batches
                                </x-ui.button>

                                <x-ui.button :href="route('products.edit', $product)" variant="secondary" size="sm" class="!px-2">
                                    Edit
                                </x-ui.button>

                                <x-ui.confirm-button
                                    :action="route('products.toggle-active', $product)"
                                    method="PATCH"
                                    :message="$product->is_active ? 'Deactivate this product?' : 'Reactivate this product?'"
                                    :variant="$product->is_active ? 'danger' : 'secondary'"
                                    class="!px-2"
                                >
                                    {{ $product->is_active ? 'Deactivate' : 'Activate' }}
                                </x-ui.confirm-button>
                            </div>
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

<x-layout.app>
    <x-ui.page-header title="Products" subtitle="Manage medicines, prices and stock levels">
        <x-slot:actions>
            <x-ui.button :href="route('products.create')">Add product</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <div class="mb-4">
            <x-ui.search-bar :action="route('products.index')" placeholder="Search products by name" />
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
            <x-ui.table>
                <x-slot:head>
                    <x-ui.th>Name</x-ui.th>
                    <x-ui.th align="right">Units / pack</x-ui.th>
                    <x-ui.th align="right">Pack price</x-ui.th>
                    <x-ui.th align="right">Unit price</x-ui.th>
                    <x-ui.th align="right">Stock</x-ui.th>
                    <x-ui.th>Status</x-ui.th>
                    <x-ui.th align="right">Actions</x-ui.th>
                </x-slot:head>

                @foreach ($products as $product)
                    <tr class="hover:bg-gray-50">
                        <x-ui.td class="font-medium text-gray-900">{{ $product->name }}</x-ui.td>
                        <x-ui.td align="right">{{ $product->units_per_pack }}</x-ui.td>
                        <x-ui.td align="right"><x-ui.money :amount="$product->pack_price" /></x-ui.td>
                        <x-ui.td align="right"><x-ui.money :amount="$product->unit_price" /></x-ui.td>
                        <x-ui.td align="right">{{ (int) $product->current_stock }}</x-ui.td>
                        <x-ui.td>
                            @if (! $product->is_active)
                                <x-ui.badge color="gray">Inactive</x-ui.badge>
                            @elseif ((int) $product->current_stock === 0)
                                <x-ui.badge color="red">Out of stock</x-ui.badge>
                            @elseif ((int) $product->current_stock <= $product->reorder_level)
                                <x-ui.badge color="amber">Low stock</x-ui.badge>
                            @else
                                <x-ui.badge color="green">In stock</x-ui.badge>
                            @endif
                        </x-ui.td>
                        <x-ui.td align="right">
                            <div class="flex justify-end gap-2">
                                <x-ui.button :href="route('products.edit', $product)" variant="secondary" size="sm">
                                    Edit
                                </x-ui.button>

                                <x-ui.confirm-button
                                    :action="route('products.toggle-active', $product)"
                                    method="PATCH"
                                    :message="$product->is_active ? 'Deactivate this product?' : 'Reactivate this product?'"
                                    :variant="$product->is_active ? 'danger' : 'secondary'"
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

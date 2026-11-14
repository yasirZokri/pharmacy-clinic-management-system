<x-layout.app>
    <x-ui.page-header title="Sales counter" subtitle="Search medicines, build a cart and confirm the sale" />

    @if ($errors->any())
        <x-ui.alert variant="error" :message="$errors->first()" />
    @endif

    <script>
        window.salesPageData = {{ Js::from([
            'cart' => $initialCart,
            'currency' => config('pharmacy.currency.symbol'),
            'searchUrl' => route('sales.search'),
        ]) }};
    </script>

    <div
        x-data="{
            cart: window.salesPageData.cart,
            currency: window.salesPageData.currency,
            searchUrl: window.salesPageData.searchUrl,
            term: '',
            results: [],
            loading: false,
            searched: false,
            requestId: 0,
            money(value) {
                return this.currency + new Intl.NumberFormat('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                }).format(Number(value || 0));
            },
            price(value) {
                return value === null ? '—' : this.money(value);
            },
            unitsFor(line) {
                const quantity = Number(line.quantity || 0);

                return line.mode === 'pack' ? quantity * line.units_per_pack : quantity;
            },
            usedUnits(productId, exceptIndex = null) {
                return this.cart.reduce((total, line, index) => {
                    if (line.id !== productId || index === exceptIndex) {
                        return total;
                    }

                    return total + this.unitsFor(line);
                }, 0);
            },
            maxFor(line, index) {
                const freeUnits = line.stock - this.usedUnits(line.id, index);

                return line.mode === 'pack' ? Math.floor(freeUnits / line.units_per_pack) : freeUnits;
            },
            canAdd(product) {
                return product.available && this.usedUnits(product.id) < product.stock;
            },
            add(product) {
                if (! this.canAdd(product)) {
                    return;
                }

                const existing = this.cart.find((line) => line.id === product.id && line.mode === 'unit');

                if (existing) {
                    existing.quantity += 1;

                    return;
                }

                this.cart.push({ ...product, mode: 'unit', quantity: 1 });
            },
            clampQuantity(line, index) {
                const max = Math.max(1, this.maxFor(line, index));
                const quantity = Math.floor(Number(line.quantity) || 1);

                line.quantity = Math.min(Math.max(1, quantity), max);
            },
            changeMode(line, index) {
                this.clampQuantity(line, index);
            },
            removeLine(index) {
                this.cart.splice(index, 1);
            },
            lineTotal(line) {
                const price = line.mode === 'pack' ? line.pack_price : line.unit_price;

                return Number(line.quantity || 0) * Number(price || 0);
            },
            grandTotal() {
                return this.cart.reduce((total, line) => total + this.lineTotal(line), 0);
            },
            searchProducts() {
                const term = this.term.trim();

                if (term.length < 2) {
                    this.results = [];
                    this.searched = false;
                    this.loading = false;

                    return;
                }

                const requestId = ++this.requestId;
                this.loading = true;

                fetch(this.searchUrl + '?search=' + encodeURIComponent(term), {
                    headers: { Accept: 'application/json' },
                })
                    .then((response) => response.json())
                    .then((data) => {
                        if (requestId !== this.requestId) {
                            return;
                        }

                        this.results = data.products;
                        this.searched = true;
                    })
                    .catch(() => {
                        if (requestId !== this.requestId) {
                            return;
                        }

                        this.results = [];
                        this.searched = true;
                    })
                    .finally(() => {
                        if (requestId === this.requestId) {
                            this.loading = false;
                        }
                    });
            },
        }"
    >
        <x-ui.card class="mb-6">
            <x-slot:header>Find a medicine</x-slot:header>

            <label for="sales-search" class="block text-sm font-medium text-gray-700">Search by name</label>
            <input
                id="sales-search"
                type="search"
                x-model="term"
                @input.debounce.300ms="searchProducts()"
                placeholder="Type at least 2 characters"
                autocomplete="off"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 sm:text-sm"
            >

            <p x-show="loading" class="mt-3 text-sm text-gray-500">Searching…</p>

            <p x-show="searched && ! loading && results.length === 0" class="mt-3 text-sm text-gray-500">
                No active products match your search.
            </p>

            <ul x-show="results.length > 0" class="mt-3 divide-y divide-gray-100 rounded-md border border-gray-200">
                <template x-for="product in results" :key="product.id">
                    <li class="flex flex-col gap-2 p-3 sm:flex-row sm:items-center sm:justify-between" :class="! product.available && 'bg-gray-50'">
                        <div>
                            <p class="text-sm font-medium text-gray-900" x-text="product.name"></p>

                            <p class="mt-1 text-xs text-gray-500">
                                <span>Stock: </span><span x-text="product.stock"></span>
                                <span> &middot; Unit </span><span x-text="price(product.unit_price)"></span>
                                <span> &middot; Pack </span><span x-text="price(product.pack_price)"></span>
                            </p>

                            <p x-show="! product.available" class="mt-1 text-xs font-medium text-red-600" x-text="product.reason"></p>
                        </div>

                        <x-ui.button type="button" variant="success" size="sm" x-bind:disabled="! canAdd(product)" @click="add(product)">
                            Add
                        </x-ui.button>
                    </li>
                </template>
            </ul>
        </x-ui.card>

        <form method="POST" action="{{ route('sales.store') }}">
            @csrf

            <x-ui.card>
                <x-slot:header>Cart</x-slot:header>

                <div x-show="cart.length === 0">
                    <x-ui.empty-state title="Cart is empty" description="Search for a medicine above and add it to the cart." />
                </div>

                <div x-show="cart.length > 0">
                    <x-ui.table>
                        <x-slot:head>
                            <x-ui.th>Medicine</x-ui.th>
                            <x-ui.th>Mode</x-ui.th>
                            <x-ui.th align="right">Quantity</x-ui.th>
                            <x-ui.th align="right">Line total</x-ui.th>
                            <x-ui.th align="right">Actions</x-ui.th>
                        </x-slot:head>

                        <template x-for="(line, index) in cart" :key="line.id + '-' + line.mode">
                            <tr>
                                <x-ui.td>
                                    <p class="font-medium text-gray-900" x-text="line.name"></p>

                                    <p class="mt-1 text-xs text-gray-500">
                                        <span x-text="line.units_per_pack + ' units per pack'"></span>
                                        <span> &middot; Stock: </span><span x-text="line.stock"></span>
                                    </p>
                                </x-ui.td>

                                <x-ui.td>
                                    <select
                                        x-model="line.mode"
                                        @change="changeMode(line, index)"
                                        :name="'items[' + index + '][mode]'"
                                        class="rounded-md border-gray-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500"
                                    >
                                        <option value="unit">Unit</option>
                                        <option
                                            value="pack"
                                            :disabled="Math.floor((line.stock - usedUnits(line.id, index)) / line.units_per_pack) < 1"
                                        >
                                            Pack
                                        </option>
                                    </select>
                                </x-ui.td>

                                <x-ui.td align="right">
                                    <input
                                        type="number"
                                        min="1"
                                        :max="maxFor(line, index)"
                                        x-model.number="line.quantity"
                                        @change="clampQuantity(line, index)"
                                        :name="'items[' + index + '][quantity]'"
                                        class="w-20 rounded-md border-gray-300 text-right text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500"
                                    >
                                    <input type="hidden" :name="'items[' + index + '][product_id]'" :value="line.id">
                                </x-ui.td>

                                <x-ui.td align="right">
                                    <span x-text="money(lineTotal(line))"></span>
                                </x-ui.td>

                                <x-ui.td align="right">
                                    <x-ui.button type="button" variant="danger" size="sm" @click="removeLine(index)">
                                        Remove
                                    </x-ui.button>
                                </x-ui.td>
                            </tr>
                        </template>
                    </x-ui.table>
                </div>

                <div class="mt-6 flex flex-col gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-gray-500">Payment is collected in full at the counter.</p>

                    <div class="flex flex-wrap items-center gap-4">
                        <p class="text-base font-semibold text-gray-900">
                            Total <span class="ml-1 text-primary-700" x-text="money(grandTotal())"></span>
                        </p>

                        <x-ui.button type="submit" variant="success" x-bind:disabled="cart.length === 0">
                            Confirm sale
                        </x-ui.button>
                    </div>
                </div>
            </x-ui.card>
        </form>
    </div>
</x-layout.app>

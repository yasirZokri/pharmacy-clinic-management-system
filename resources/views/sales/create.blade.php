<x-layout.app>
    <x-ui.page-header title="Sales counter" subtitle="Search medicines, build a cart and confirm the sale" />

    @if ($errors->any())
        <x-ui.alert variant="error" :message="$errors->first()" />
    @endif

    <script>
        window.salesPageData = {{ Js::from([
            'cart' => $initialCart,
            'initialTotal' => $initialTotal,
            'currency' => config('pharmacy.currency.symbol'),
        ]) }};
    </script>

    <div
        x-data="{
            cart: window.salesPageData.cart,
            currency: window.salesPageData.currency,
            payableTotal: window.salesPageData.initialTotal,
            quoteEndpoint: @js(route('sales.quote')),
            quoting: false,
            quoteError: '',
            async openPayment() {
                this.quoteError = '';
                this.quoting = true;

                try {
                    const response = await fetch(this.quoteEndpoint, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        },
                        body: new FormData(this.$refs.saleForm),
                    });

                    const data = await response.json();

                    if (! response.ok) {
                        this.quoteError = data.message || 'The total could not be calculated.';

                        return;
                    }

                    this.payableTotal = Number(data.total);
                    this.$dispatch('payment-total', { name: 'sale-payment', total: this.payableTotal });
                    this.$dispatch('open-modal', 'sale-payment');
                } catch (error) {
                    this.quoteError = 'The total could not be calculated.';
                } finally {
                    this.quoting = false;
                }
            },
            money(value) {
                return this.currency + new Intl.NumberFormat('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                }).format(Number(value || 0));
            },
            unitsIn(line) {
                if (line.mode === 'pack') {
                    return Number(line.units_per_pack || 0);
                }

                if (line.mode === 'strip') {
                    return Number(line.units_per_strip || 0);
                }

                return 1;
            },
            unitsFor(line) {
                return Number(line.quantity || 0) * this.unitsIn(line);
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
                const unitsPer = this.unitsIn(line);

                return unitsPer > 0 ? Math.floor(freeUnits / unitsPer) : 0;
            },
            canAdd(product) {
                return product.available && this.usedUnits(product.id) < product.stock;
            },
            add(product) {
                if (! this.canAdd(product)) {
                    return;
                }

                const mode = product.sellable_types.includes('unit')
                    ? 'unit'
                    : product.sellable_types[0];

                if (! mode) {
                    return;
                }

                const existing = this.cart.find((line) => line.id === product.id && line.mode === mode);

                if (existing) {
                    existing.quantity += 1;

                    return;
                }

                this.cart.push({ ...product, mode, quantity: 1 });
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
                return Number(line.quantity || 0) * Number(line[line.mode + '_price'] || 0);
            },
            grandTotal() {
                return this.cart.reduce((total, line) => total + this.lineTotal(line), 0);
            },
        }"
        @product-selected="add($event.detail)"
    >
        <div
            x-show="quoteError"
            x-cloak
            class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
            x-text="quoteError"
        ></div>

        <x-ui.card class="mb-6">
            <x-slot:header>Find a medicine</x-slot:header>

            <x-ui.search-suggest
                :endpoint="route('sales.search')"
                mode="sales"
                placeholder="Search by medicine name"
                :currency="config('pharmacy.currency.symbol')"
            />
        </x-ui.card>

        <form id="sale-form" x-ref="saleForm" method="POST" action="{{ route('sales.store') }}">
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
                                        <span x-text="money(line[line.mode + '_price']) + ' / ' + line.mode"></span>
                                        <span> &middot; Pack: </span><span x-text="line.units_per_pack"></span>
                                        <template x-if="line.units_per_strip !== null">
                                            <span> &middot; Strip: <span x-text="line.units_per_strip"></span></span>
                                        </template>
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
                                        <option
                                            value="unit"
                                            :disabled="line.unit_price === null || line.stock - usedUnits(line.id, index) < 1"
                                        >
                                            Unit
                                        </option>
                                        <option
                                            value="strip"
                                            :disabled="line.strip_price === null || line.units_per_strip === null || Math.floor((line.stock - usedUnits(line.id, index)) / line.units_per_strip) < 1"
                                        >
                                            Strip
                                        </option>
                                        <option
                                            value="pack"
                                            :disabled="line.pack_price === null || Math.floor((line.stock - usedUnits(line.id, index)) / line.units_per_pack) < 1"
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
                    <p class="text-sm text-gray-500">Payment is collected after the sale is confirmed.</p>

                    <div class="flex flex-wrap items-center gap-4">
                        <p class="text-base font-semibold text-gray-900">
                            Total <span class="ml-1 text-primary-700" x-text="money(grandTotal())"></span>
                        </p>

                        <x-ui.button type="button" variant="success" x-bind:disabled="cart.length === 0 || quoting" @click="openPayment()">
                            <span x-text="quoting ? 'Calculating...' : 'Confirm sale'"></span>
                        </x-ui.button>
                    </div>
                </div>
            </x-ui.card>
        </form>

        <x-ui.payment-modal
            name="sale-payment"
            title="Sale payment"
            :total="$initialTotal"
            :action="route('sales.store')"
            form-id="sale-form"
            total-label="Sale total"
            submit-label="Confirm sale"
            :show="$errors->any() && $initialCart !== []"
        />
    </div>
</x-layout.app>

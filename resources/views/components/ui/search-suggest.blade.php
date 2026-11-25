@props([
    'endpoint',
    'mode' => 'products',
    'action' => null,
    'name' => 'search',
    'value' => '',
    'placeholder' => 'Search...',
    'minChars' => 1,
    'currency' => null,
])

@php($isProducts = $mode === 'products')

<div
    class="relative"
    @click.outside="open = false"
    x-data="{
        query: '',
        suggestions: [],
        highlighted: -1,
        open: false,
        loading: false,
        requestId: 0,
        endpoint: '',
        mode: 'products',
        action: '',
        minChars: 1,
        currency: '',
        init() {
            this.endpoint = this.$el.dataset.endpoint;
            this.mode = this.$el.dataset.mode;
            this.action = this.$el.dataset.action;
            this.minChars = Number(this.$el.dataset.minChars);
            this.currency = this.$el.dataset.currency;
            this.query = this.$el.dataset.value;
        },
        money(value) {
            return this.currency + new Intl.NumberFormat('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            }).format(Number(value || 0));
        },
        price(value) {
            return value === null ? '—' : this.money(value);
        },
        suggest() {
            const term = this.query.trim();

            if (term.length < this.minChars) {
                this.requestId += 1;
                this.suggestions = [];
                this.open = false;
                this.loading = false;

                return;
            }

            const requestId = ++this.requestId;
            this.loading = true;

            fetch(this.endpoint + '?search=' + encodeURIComponent(term), {
                headers: { Accept: 'application/json' },
            })
                .then((response) => response.json())
                .then((data) => {
                    if (requestId !== this.requestId) {
                        return;
                    }

                    this.suggestions = data.suggestions || [];
                    this.highlighted = this.suggestions.length > 0 ? 0 : -1;
                    this.open = true;
                })
                .catch(() => {
                    if (requestId !== this.requestId) {
                        return;
                    }

                    this.suggestions = [];
                    this.highlighted = -1;
                    this.open = true;
                })
                .finally(() => {
                    if (requestId === this.requestId) {
                        this.loading = false;
                    }
                });
        },
        move(direction) {
            if (! this.open || this.suggestions.length === 0) {
                return;
            }

            const count = this.suggestions.length;
            this.highlighted = direction === 1
                ? (this.highlighted + 1) % count
                : (this.highlighted - 1 + count) % count;
        },
        onEnter() {
            if (this.open && this.highlighted >= 0 && this.suggestions[this.highlighted]) {
                this.choose(this.suggestions[this.highlighted]);

                return;
            }

            if (this.mode === 'products') {
                this.$refs.form.submit();
            }
        },
        choose(suggestion) {
            if (this.mode === 'sales') {
                if (! suggestion.available) {
                    return;
                }

                this.$dispatch('product-selected', suggestion);
                this.query = '';
                this.suggestions = [];
                this.highlighted = -1;
                this.open = false;
                this.$nextTick(() => this.$refs.input.focus());

                return;
            }

            window.location.href = this.action + '?' + new URLSearchParams({
                search: suggestion.name,
                exact: '1',
            }).toString();
        },
        handleSubmit() {
            if (this.mode === 'products') {
                this.open = false;
                this.$refs.form.submit();
            }
        },
    }"
    data-endpoint="{{ $endpoint }}"
    data-mode="{{ $mode }}"
    data-action="{{ $action }}"
    data-value="{{ $value }}"
    data-min-chars="{{ $minChars }}"
    data-currency="{{ $currency ?? config('pharmacy.currency.symbol') }}"
>
    <form x-ref="form" method="GET" :action="mode === 'products' ? action : ''" @submit.prevent="handleSubmit">
        @if ($isProducts)
            @foreach (request()->except([$name, 'page', 'exact']) as $key => $queryValue)
                @if (is_scalar($queryValue))
                    <input type="hidden" name="{{ $key }}" value="{{ $queryValue }}">
                @endif
            @endforeach
        @endif

        <div class="flex flex-col gap-2 sm:flex-row">
            <div class="relative w-full">
                <input
                    x-ref="input"
                    type="search"
                    name="{{ $name }}"
                    x-model="query"
                    @input.debounce.175ms="suggest()"
                    @keydown.arrow-down.prevent="move(1)"
                    @keydown.arrow-up.prevent="move(-1)"
                    @keydown.enter.prevent="onEnter()"
                    @keydown.escape="open = false"
                    @focus="open = suggestions.length > 0"
                    placeholder="{{ $placeholder }}"
                    autocomplete="off"
                    aria-autocomplete="list"
                    :aria-expanded="open"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 sm:text-sm"
                >

                <div
                    x-show="open"
                    x-cloak
                    class="absolute z-50 mt-1 w-full overflow-hidden rounded-md border border-gray-200 bg-white shadow-lg"
                >
                    <template x-for="(suggestion, index) in suggestions" :key="suggestion.id">
                        <button
                            type="button"
                            @click="choose(suggestion)"
                            @mouseenter="highlighted = index"
                            :disabled="mode === 'sales' && ! suggestion.available"
                            class="flex w-full items-start justify-between gap-3 px-4 py-2 text-left text-sm hover:bg-primary-50 disabled:cursor-not-allowed disabled:hover:bg-white"
                            :class="{ 'bg-primary-50': index === highlighted, 'opacity-60': mode === 'sales' && ! suggestion.available }"
                        >
                            <span class="min-w-0">
                                <span class="block font-medium text-gray-900" x-text="suggestion.name"></span>

                                <template x-if="mode === 'sales'">
                                    <span class="mt-1 block text-xs text-gray-500">
                                        <span x-text="'Stock: ' + suggestion.stock"></span>
                                        <template x-if="suggestion.unit_price !== null">
                                            <span> &middot; Unit <span x-text="price(suggestion.unit_price)"></span></span>
                                        </template>
                                        <template x-if="suggestion.strip_price !== null">
                                            <span> &middot; Strip <span x-text="price(suggestion.strip_price)"></span></span>
                                        </template>
                                        <template x-if="suggestion.pack_price !== null">
                                            <span> &middot; Pack <span x-text="price(suggestion.pack_price)"></span></span>
                                        </template>
                                    </span>
                                </template>

                                <template x-if="mode === 'sales' && ! suggestion.available">
                                    <span class="mt-1 block text-xs font-medium text-red-600" x-text="suggestion.reason"></span>
                                </template>
                            </span>

                            <template x-if="mode === 'sales' && ! suggestion.available">
                                <span class="shrink-0 text-xs text-gray-400">Unavailable</span>
                            </template>
                        </button>
                    </template>

                    <p x-show="loading" class="px-4 py-3 text-sm text-gray-500">Searching…</p>
                    <p x-show="! loading && suggestions.length === 0" class="px-4 py-3 text-sm text-gray-500">
                        No medicine found
                    </p>
                </div>
            </div>

            @if ($isProducts)
                <div class="flex gap-2">
                    <x-ui.button type="submit" variant="secondary">Search</x-ui.button>

                    @if (request()->filled($name))
                        <x-ui.button :href="url()->current()" variant="secondary">Clear</x-ui.button>
                    @endif
                </div>
            @endif
        </div>
    </form>
</div>

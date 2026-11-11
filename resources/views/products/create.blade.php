<x-layout.app>
    <x-ui.page-header title="Add product" subtitle="Create a new medicine" />

    <x-ui.card class="max-w-2xl">
        <form method="POST" action="{{ route('products.store') }}">
            @csrf

            @include('products._form', ['product' => null])

            <div class="mt-6 flex flex-wrap gap-2">
                <x-ui.button type="submit">Save product</x-ui.button>
                <x-ui.button :href="route('products.index')" variant="secondary">Cancel</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layout.app>

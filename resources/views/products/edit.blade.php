<x-layout.app>
    <x-ui.page-header title="Edit product" :subtitle="$product->name" />

    <x-ui.card class="max-w-2xl">
        <form method="POST" action="{{ route('products.update', $product) }}">
            @csrf
            @method('PATCH')

            @include('products._form', ['product' => $product])

            <div class="mt-6 flex flex-wrap gap-2">
                <x-ui.button type="submit">Save changes</x-ui.button>
                <x-ui.button :href="route('products.index')" variant="secondary">Cancel</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layout.app>

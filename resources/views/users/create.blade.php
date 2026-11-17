<x-layout.app>
    <x-ui.page-header title="Add user" subtitle="Create a staff account" />

    <x-ui.card class="max-w-2xl">
        <form method="POST" action="{{ route('users.store') }}">
            @csrf

            @include('users._form', ['user' => null])

            <div class="mt-6 flex flex-wrap gap-2">
                <x-ui.button type="submit">Save user</x-ui.button>
                <x-ui.button :href="route('users.index')" variant="secondary">Cancel</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layout.app>

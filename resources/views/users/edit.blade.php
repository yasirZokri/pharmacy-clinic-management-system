<x-layout.app>
    <x-ui.page-header title="Edit user" :subtitle="$user->name" />

    <x-ui.card class="max-w-2xl">
        <form method="POST" action="{{ route('users.update', $user) }}">
            @csrf
            @method('PATCH')

            @include('users._form', ['user' => $user])

            <div class="mt-6 flex flex-wrap gap-2">
                <x-ui.button type="submit">Save changes</x-ui.button>
                <x-ui.button :href="route('users.index')" variant="secondary">Cancel</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layout.app>

<x-layout.app>
    <x-ui.page-header title="Edit patient" :subtitle="$patient->name" />

    <x-ui.card class="max-w-2xl">
        <form method="POST" action="{{ route('patients.update', $patient) }}">
            @csrf
            @method('PATCH')

            @include('patients._form', ['patient' => $patient])

            <div class="mt-6 flex flex-wrap gap-2">
                <x-ui.button type="submit">Save changes</x-ui.button>
                <x-ui.button :href="route('patients.show', $patient)" variant="secondary">Cancel</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layout.app>

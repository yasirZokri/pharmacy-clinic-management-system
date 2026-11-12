<x-layout.app>
    <x-ui.page-header title="Add patient" subtitle="Create a new patient record" />

    <x-ui.card class="max-w-2xl">
        <form method="POST" action="{{ route('patients.store') }}">
            @csrf

            @include('patients._form', ['patient' => null])

            <div class="mt-6 flex flex-wrap gap-2">
                <x-ui.button type="submit">Save patient</x-ui.button>
                <x-ui.button :href="route('patients.index')" variant="secondary">Cancel</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layout.app>

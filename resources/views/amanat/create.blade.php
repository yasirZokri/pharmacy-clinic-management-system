<x-layout.app>
    <x-ui.page-header title="Add trust holder" subtitle="Record a person whose money is held in trust" />

    <x-ui.card class="max-w-2xl">
        <form method="POST" action="{{ route('amanat.store') }}" class="space-y-4">
            @csrf

            <x-form.field name="name" label="Name" required />

            <x-form.field name="phone" label="Phone" />

            <x-form.textarea name="note" label="Note" :rows="3" />

            <div class="flex flex-wrap gap-2">
                <x-ui.button type="submit">Save holder</x-ui.button>
                <x-ui.button :href="route('amanat.index')" variant="secondary">Cancel</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layout.app>

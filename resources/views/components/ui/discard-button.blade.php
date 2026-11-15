@props([
    'name',
    'action',
    'title' => 'Discard stock',
    'warning',
    'label' => 'Discard',
    'defaultReason' => 'damaged',
])

<div x-data>
    <x-ui.button type="button" variant="danger" size="sm" x-on:click="$dispatch('open-modal', '{{ $name }}')">
        {{ $label }}
    </x-ui.button>
</div>

<x-modal :name="$name" maxWidth="md">
    <form method="POST" action="{{ $action }}" class="p-6">
        @csrf

        <h2 class="text-lg font-semibold text-gray-900">{{ $title }}</h2>
        <p class="mt-2 text-sm text-gray-600">{{ $warning }}</p>
        <p class="mt-2 text-sm font-medium text-red-600">This cannot be undone.</p>

        <div class="mt-4 space-y-4">
            <x-form.select name="reason" label="Reason" :options="['expired' => 'Expired', 'damaged' => 'Damaged', 'other' => 'Other']" :selected="$defaultReason" required />
            <x-form.field name="note" label="Note" />
        </div>

        <div class="mt-6 flex justify-end gap-2">
            <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', '{{ $name }}')">
                Cancel
            </x-ui.button>
            <x-ui.button type="submit" variant="danger">{{ $label }}</x-ui.button>
        </div>
    </form>
</x-modal>

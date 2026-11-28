<x-ui.card>
    <x-slot:header>{{ $type->label() }}</x-slot:header>

    <form method="POST" action="{{ route('amanat.transactions.store', $holder) }}" class="space-y-4">
        @csrf

        <input type="hidden" name="type" value="{{ $type->value }}">

        <x-form.field name="amount" label="Amount ($)" type="number" required step="0.01" min="0.01" />

        <x-form.field
            name="transacted_at"
            label="Date"
            type="date"
            required
            :value="old('transacted_at', today()->toDateString())"
        />

        <x-form.textarea
            name="note"
            label="Note"
            :rows="2"
            hint="Use a note to explain corrections."
        />

        <x-ui.button
            type="submit"
            :variant="$type === \App\Enums\TrustTransactionType::Deposit ? 'success' : 'danger'"
        >
            {{ $type->label() }}
        </x-ui.button>
    </form>
</x-ui.card>

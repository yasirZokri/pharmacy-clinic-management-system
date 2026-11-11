<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-form.field name="name" label="Name" :value="$product?->name" required />
    </div>

    <x-form.field
        name="units_per_pack"
        label="Units per pack"
        type="number"
        min="1"
        :value="$product?->units_per_pack ?? 1"
        hint="Smallest units contained in one pack."
        required
    />

    <x-form.field
        name="reorder_level"
        label="Reorder level"
        type="number"
        min="0"
        :value="$product?->reorder_level ?? 0"
        hint="Low-stock threshold in smallest units."
        required
    />

    <x-form.field
        name="pack_price"
        label="Pack price"
        type="number"
        step="0.01"
        min="0"
        :value="$product?->pack_price"
        hint="Leave empty if you only price single units."
    />

    <x-form.field
        name="unit_price"
        label="Unit price"
        type="number"
        step="0.01"
        min="0"
        :value="$product?->unit_price"
        hint="At least one price is required for selling."
    />

    @if ($product)
        <div class="sm:col-span-2">
            <x-form.checkbox name="is_active" label="Active" :checked="$product->is_active" />
        </div>
    @endif
</div>

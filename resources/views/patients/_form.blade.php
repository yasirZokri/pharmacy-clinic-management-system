<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-form.field name="name" label="Full name" :value="$patient?->name" required />
    </div>

    <x-form.field
        name="phone"
        label="Phone"
        :value="$patient?->phone"
        hint="Somali or international format, e.g. +252612345678."
    />

    <x-form.field
        name="age"
        label="Age"
        type="number"
        min="0"
        max="120"
        :value="$patient?->age"
    />

    <div class="sm:col-span-2">
        <x-form.textarea
            name="allergies"
            label="Allergies"
            rows="3"
            :value="$patient?->allergies"
            hint="Known allergies or reactions, if any."
        />
    </div>
</div>

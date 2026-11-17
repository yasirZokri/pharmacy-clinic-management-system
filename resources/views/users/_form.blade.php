<div class="grid gap-4 sm:grid-cols-2">
    <x-form.field name="name" label="Name" :value="$user?->name" required />

    <x-form.field name="email" label="Email" type="email" :value="$user?->email" required />

    <x-form.select
        name="role"
        label="Role"
        :options="['user' => 'User', 'admin' => 'Admin']"
        :selected="$user?->role?->value ?? 'user'"
        required
    />

    <div class="sm:col-span-2">
        <x-form.field
            name="password"
            :label="$user ? 'New password' : 'Password'"
            type="password"
            :hint="$user ? 'Leave blank to keep the current password.' : 'At least 8 characters.'"
            :required="! $user"
        />
    </div>

    <div class="sm:col-span-2">
        <x-form.field
            name="password_confirmation"
            label="Confirm password"
            type="password"
            :required="! $user"
        />
    </div>
</div>

<x-layout.app>
    <x-ui.page-header title="Users" subtitle="Manage staff accounts and roles">
        <x-slot:actions>
            <x-ui.button :href="route('users.create')">Add user</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        @if ($users->isEmpty())
            <x-ui.empty-state title="No users yet" description="Add a staff account to get started.">
                <x-slot:action>
                    <x-ui.button :href="route('users.create')">Add user</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <x-ui.table>
                <x-slot:head>
                    <x-ui.th>Name</x-ui.th>
                    <x-ui.th>Email</x-ui.th>
                    <x-ui.th>Role</x-ui.th>
                    <x-ui.th>Created</x-ui.th>
                    <x-ui.th align="right">Actions</x-ui.th>
                </x-slot:head>

                @foreach ($users as $user)
                    <tr class="hover:bg-gray-50">
                        <x-ui.td class="font-medium text-gray-900">{{ $user->name }}</x-ui.td>
                        <x-ui.td>{{ $user->email }}</x-ui.td>
                        <x-ui.td>
                            <x-ui.badge :color="$user->role->badgeColor()">{{ $user->role->label() }}</x-ui.badge>
                        </x-ui.td>
                        <x-ui.td>{{ $user->created_at?->format('Y-m-d') }}</x-ui.td>
                        <x-ui.td align="right">
                            <div class="flex justify-end gap-2">
                                <x-ui.button :href="route('users.edit', $user)" variant="secondary" size="sm">
                                    Edit
                                </x-ui.button>

                                @unless ($user->is(auth()->user()))
                                    <x-ui.confirm-button
                                        :action="route('users.destroy', $user)"
                                        method="DELETE"
                                        message="Delete this user?"
                                    >
                                        Delete
                                    </x-ui.confirm-button>
                                @endunless
                            </div>
                        </x-ui.td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="mt-4">{{ $users->links() }}</div>
        @endif
    </x-ui.card>
</x-layout.app>

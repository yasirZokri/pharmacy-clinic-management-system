<div class="flex h-full flex-col">
    <div class="flex h-16 items-center justify-between border-b border-gray-100 px-4">
        <a href="{{ route(auth()->user()->homeRoute()) }}" class="text-lg font-semibold text-primary-700">
            <x-application-logo mark="h-10 w-10" />
        </a>

        <button type="button" @click="sidebarOpen = false"
                class="rounded-md p-1 text-gray-500 hover:bg-gray-100 lg:hidden" aria-label="Close menu">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <nav class="flex-1 flex flex-col justify-evenly gap-1 overflow-y-auto p-3">
        @foreach (collect(config('navigation'))->filter(fn (array $item) => empty($item['admin']) || auth()->user()->isAdmin()) as $item)
            <x-layout.nav-link :href="route($item['route'])" :active="request()->routeIs($item['active'])" :icon="$item['icon'] ?? null">
                {{ $item['label'] }}
            </x-layout.nav-link>
        @endforeach
    </nav>

    <div class="border-t border-gray-100 p-3">
        <div class="px-3 py-2">
            <p class="truncate text-sm font-medium text-gray-900">{{ auth()->user()->name }}</p>
            <p class="truncate text-xs text-gray-500">{{ auth()->user()->email }}</p>
        </div>

        <a href="{{ route('profile.edit') }}" class="block rounded-md px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 hover:text-gray-900">
            Profile
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="block w-full rounded-md px-3 py-2 text-left text-sm text-gray-600 hover:bg-gray-50 hover:text-gray-900">
                Log out
            </button>
        </form>
    </div>
</div>

@props(['href', 'active' => false, 'icon' => null])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'relative flex flex-1 items-center rounded-md px-3 py-3.5 text-lg font-medium transition '
    .($active ? 'bg-primary-50 text-primary-700' : 'text-gray-600 hover:bg-white/70 hover:text-gray-900')]) }}>
    @if ($active)
        <span class="absolute inset-y-1 left-0 w-1 rounded-r bg-amber-400"></span>
    @endif

    @if ($icon === 'users')
        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
        </svg>
    @endif

    <span class="pl-2">{{ $slot }}</span>
</a>

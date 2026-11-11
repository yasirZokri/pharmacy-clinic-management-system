@props(['href', 'active' => false])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'relative flex items-center rounded-md px-3 py-2 text-sm font-medium transition '
    .($active ? 'bg-primary-50 text-primary-700' : 'text-gray-600 hover:bg-white/70 hover:text-gray-900')]) }}>
    @if ($active)
        <span class="absolute inset-y-1 left-0 w-1 rounded-r bg-amber-400"></span>
    @endif

    <span class="pl-2">{{ $slot }}</span>
</a>

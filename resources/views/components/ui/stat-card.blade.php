@props(['label', 'hint' => null])

<div {{ $attributes->merge(['class' => 'rounded-lg border border-gray-200 bg-white p-4 shadow-sm']) }}>
    <p class="text-sm text-gray-500">{{ $label }}</p>
    <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $slot }}</p>

    @isset($breakdown)
        <div class="mt-1 text-xs text-gray-500">{{ $breakdown }}</div>
    @endisset

    @if ($hint)
        <p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
    @endif
</div>

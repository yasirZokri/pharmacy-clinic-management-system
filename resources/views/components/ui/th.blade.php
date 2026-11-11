@props(['align' => 'left'])

@php
    $alignment = match ($align) {
        'right' => 'text-right',
        'center' => 'text-center',
        default => 'text-left',
    };
@endphp

<th scope="col" {{ $attributes->merge(['class' => 'whitespace-nowrap px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 '.$alignment]) }}>
    {{ $slot }}
</th>

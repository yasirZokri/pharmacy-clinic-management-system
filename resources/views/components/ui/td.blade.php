@props(['align' => 'left'])

@php
    $alignment = match ($align) {
        'right' => 'text-right',
        'center' => 'text-center',
        default => 'text-left',
    };
@endphp

<td {{ $attributes->merge(['class' => 'whitespace-nowrap px-4 py-3 '.$alignment]) }}>
    {{ $slot }}
</td>

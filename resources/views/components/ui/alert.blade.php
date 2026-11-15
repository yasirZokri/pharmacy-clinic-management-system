@props(['variant' => 'success', 'message' => null])

@php
    $variants = [
        'success' => 'border-primary-200 bg-primary-50 text-primary-800',
        'error' => 'border-red-200 bg-red-50 text-red-700',
        'info' => 'border-sky-200 bg-sky-50 text-sky-800',
    ];
@endphp

@if ($message || ! $slot->isEmpty())
    <div role="alert" {{ $attributes->merge(['class' => 'mb-4 rounded-md border px-4 py-3 text-sm '.($variants[$variant] ?? $variants['success'])]) }}>
        {{ $message ?? $slot }}
    </div>
@endif

@props(['mark' => 'h-10 w-10'])

<div {{ $attributes->merge(['class' => 'flex items-center gap-2']) }}>
    <img src="{{ asset('images/logo.png') }}" alt="Pharmacy logo" class="{{ $mark }} rounded-full object-contain">

    <span class="text-lg font-semibold text-primary-700">{{ config('app.name') }}</span>
</div>

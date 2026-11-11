@props(['mark' => 'h-9 w-9'])

<div {{ $attributes->merge(['class' => 'flex items-center gap-2']) }}>
    <svg class="{{ $mark }}" viewBox="0 0 40 40" fill="none" aria-hidden="true">
        <rect width="40" height="40" rx="10" class="fill-primary-600" />
        <rect x="16" y="9" width="8" height="22" rx="2" class="fill-white" />
        <rect x="9" y="16" width="22" height="8" rx="2" class="fill-white" />
        <circle cx="31" cy="9" r="3.5" class="fill-amber-400" />
    </svg>

    <span class="text-lg font-semibold text-primary-700">{{ config('app.name') }}</span>
</div>

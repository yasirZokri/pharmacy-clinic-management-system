<div {{ $attributes->merge(['class' => 'rounded-lg border border-gray-200 bg-white shadow-sm']) }}>
    @isset($header)
        <div class="rounded-t-lg border-b border-gray-100 bg-primary-50 px-4 py-3 text-sm font-semibold text-gray-700 sm:px-6">
            {{ $header }}
        </div>
    @endisset

    <div class="p-4 sm:p-6">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="rounded-b-lg border-t border-gray-100 bg-primary-50 px-4 py-3 sm:px-6">
            {{ $footer }}
        </div>
    @endisset
</div>

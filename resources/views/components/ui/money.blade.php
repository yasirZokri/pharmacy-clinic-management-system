@props(['amount' => null])

@if ($amount === null || $amount === '')
    <span class="text-gray-400">&mdash;</span>
@else
    {{ config('pharmacy.currency.symbol') }}{{ number_format((float) $amount, 2) }}
@endif

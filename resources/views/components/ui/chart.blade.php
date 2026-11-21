@props(['id', 'type', 'labels', 'datasets', 'options' => [], 'title' => '', 'height' => 'h-72'])

@php
    $values = collect($datasets)->flatMap(fn (array $dataset): array => $dataset['data'] ?? []);
    $isEmpty = $values->filter(fn ($value): bool => (float) $value !== 0.0)->isEmpty();

    $config = [
        'type' => $type,
        'data' => [
            'labels' => $labels,
            'datasets' => $datasets,
        ],
        'options' => $options,
    ];
@endphp

<div class="{{ $height }}"
    @if (! $isEmpty)
        x-data="{}"
        x-init="window.DashboardChart.init('{{ $id }}', JSON.parse(document.getElementById('{{ $id }}-config').textContent))"
        x-on:destroy="window.DashboardChart.destroy('{{ $id }}')"
    @endif
>
    @if ($isEmpty)
        <x-ui.empty-state title="No data yet" />
    @else
        <script type="application/json" id="{{ $id }}-config">{!! json_encode($config, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP) !!}</script>
        <canvas id="{{ $id }}" role="img" aria-label="{{ $title }}"
                data-currency-symbol="{{ config('pharmacy.currency.symbol') }}"></canvas>
    @endif
</div>

@push('head')
    @vite('resources/js/charts.js')
@endpush

<x-layout.app>
    <x-ui.page-header title="Dashboard" subtitle="Money received and today's activity" />

    @php
        $symbol = config('pharmacy.currency.symbol');
        $breakdown = fn (array $income): string => 'Medicine sales '.$symbol.number_format($income['sales'], 2)
            .' / Consultations '.$symbol.number_format($income['consultations'], 2)
            .' / Debt payments '.$symbol.number_format($income['debts'], 2);

        $stackedOptions = [
            'plugins' => ['legend' => ['position' => 'bottom']],
            'scales' => [
                'x' => ['stacked' => true, 'grid' => ['display' => false]],
                'y' => ['stacked' => true, 'beginAtZero' => true],
            ],
        ];

        $doughnutOptions = [
            'plugins' => ['legend' => ['position' => 'bottom']],
        ];

        $horizontalOptions = [
            'indexAxis' => 'y',
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['x' => ['beginAtZero' => true]],
        ];
    @endphp

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat-card label="Income today">
            <x-ui.money :amount="$stats['income_today']['total']" />
            <x-slot:breakdown>{{ $breakdown($stats['income_today']) }}</x-slot:breakdown>
        </x-ui.stat-card>

        <x-ui.stat-card label="Income this month">
            <x-ui.money :amount="$stats['income_month']['total']" />
            <x-slot:breakdown>{{ $breakdown($stats['income_month']) }}</x-slot:breakdown>
        </x-ui.stat-card>

        <x-ui.stat-card label="Sales count today">
            {{ $stats['sales_count'] }}
        </x-ui.stat-card>

        <x-ui.stat-card label="Visits today">
            {{ $stats['visits_today'] }}
        </x-ui.stat-card>

        <x-ui.stat-card label="Patients waiting" :hint="$stats['in_progress'] > 0 ? $stats['in_progress'].' visit in progress' : 'No visit in progress'">
            {{ $stats['waiting'] }}
        </x-ui.stat-card>

        <x-ui.stat-card label="Low stock">
            {{ $stats['low_stock'] }}
        </x-ui.stat-card>

        <x-ui.stat-card label="Near expiry">
            {{ $stats['near_expiry'] }}
        </x-ui.stat-card>

        <x-ui.stat-card label="Expired">
            {{ $stats['expired'] }}
        </x-ui.stat-card>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <x-ui.card>
            <x-slot:header>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span>Daily income (last {{ $range }} days)</span>
                    <div class="flex gap-1">
                        <x-ui.button :href="route('dashboard', ['range' => 7])"
                                     :variant="$range === 7 ? 'primary' : 'secondary'" size="sm">7 days</x-ui.button>
                        <x-ui.button :href="route('dashboard', ['range' => 30])"
                                     :variant="$range === 30 ? 'primary' : 'secondary'" size="sm">30 days</x-ui.button>
                    </div>
                </div>
            </x-slot:header>

            <x-ui.chart id="income-trend" type="bar" title="Daily income"
                        :labels="$daily['labels']" :datasets="$daily['datasets']" :options="$stackedOptions" />
        </x-ui.card>

        <x-ui.card>
            <x-slot:header>This month's income split</x-slot:header>
            <x-ui.chart id="income-split" type="doughnut" title="This month's income split"
                        :labels="$month_split['labels']" :datasets="$month_split['datasets']" :options="$doughnutOptions" />
        </x-ui.card>

        <x-ui.card>
            <x-slot:header>Debt payments received this month by source</x-slot:header>
            <x-ui.chart id="debt-sources" type="doughnut" title="Debt payments by source"
                        :labels="$debt_sources['labels']" :datasets="$debt_sources['datasets']" :options="$doughnutOptions" />
        </x-ui.card>

        <x-ui.card>
            <x-slot:header>Top 5 medicines this month (sales value)</x-slot:header>
            <x-ui.chart id="top-medicines" type="bar" title="Top 5 medicines by sales value"
                        :labels="$top_medicines['labels']" :datasets="$top_medicines['datasets']" :options="$horizontalOptions" />
        </x-ui.card>
    </div>
</x-layout.app>

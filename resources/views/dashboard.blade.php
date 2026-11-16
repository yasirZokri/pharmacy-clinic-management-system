<x-layout.app>
    <x-ui.page-header title="Dashboard" subtitle="Today's activity" />

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-ui.stat-card label="Today's sales" hint="Medicine money received today">
            <x-ui.money :amount="$stats['sales_total']" />
        </x-ui.stat-card>

        <x-ui.stat-card label="Consultation income" hint="Fees received today">
            <x-ui.money :amount="$stats['consultation_income']" />
        </x-ui.stat-card>

        <x-ui.stat-card label="Debt payments received" hint="Recorded today">
            <x-ui.money :amount="$stats['debt_payments_received']" />
        </x-ui.stat-card>

        <x-ui.stat-card label="Sales count today">
            {{ $stats['sales_count'] }}
        </x-ui.stat-card>

        <x-ui.stat-card label="Patients waiting" :hint="$stats['in_progress'] > 0 ? $stats['in_progress'].' visit in progress' : 'No visit in progress'">
            {{ $stats['waiting'] }}
        </x-ui.stat-card>

        <x-ui.stat-card label="Visits today">
            {{ $stats['visits_today'] }}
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
</x-layout.app>

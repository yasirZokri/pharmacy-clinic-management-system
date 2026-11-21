<?php

namespace App\Support;

use App\Enums\DebtSource;
use App\Enums\VisitStatus;
use App\Models\Batch;
use App\Models\DebtPayment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Visit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardStats
{
    private const COLORS = [
        'sales' => '#059669',
        'consultations' => '#d97706',
        'debts' => '#a8a29e',
        'visit' => '#d97706',
        'sale' => '#059669',
    ];

    /**
     * @return array<string, mixed>
     */
    public function all(int $range): array
    {
        $today = today();
        $dayStart = $today->copy()->startOfDay();
        $dayEnd = $today->copy()->endOfDay();
        $monthStart = $today->copy()->startOfMonth();

        return [
            'stats' => [
                'income_today' => $this->income($dayStart, $dayEnd),
                'income_month' => $this->income($monthStart, $dayEnd),
                'sales_total' => (float) $this->income($dayStart, $dayEnd)['sales'],
                'consultation_income' => (float) $this->income($dayStart, $dayEnd)['consultations'],
                'debt_payments_received' => (float) $this->income($dayStart, $dayEnd)['debts'],
                'sales_count' => Sale::query()->whereBetween('sold_at', [$dayStart, $dayEnd])->count(),
                'visits_today' => Visit::query()->whereBetween('visit_date', [$dayStart, $dayEnd])->count(),
                'waiting' => Visit::query()->whereBetween('visit_date', [$dayStart, $dayEnd])
                    ->where('status', VisitStatus::Waiting)->count(),
                'in_progress' => Visit::query()->whereBetween('visit_date', [$dayStart, $dayEnd])
                    ->where('status', VisitStatus::InProgress)->count(),
                'low_stock' => Product::query()->lowStock()->count(),
                'near_expiry' => Batch::query()->nearExpiry()->count(),
                'expired' => Batch::query()->expired()->count(),
            ],
            'range' => $range,
            'daily' => $this->dailyIncome($range),
            'month_split' => $this->doughnut(
                ['Medicine sales', 'Consultations', 'Debt payments'],
                ['sales', 'consultations', 'debts'],
                $this->income($monthStart, $dayEnd),
            ),
            'debt_sources' => $this->debtSources($monthStart, $dayEnd),
            'top_medicines' => $this->topMedicines($monthStart, $dayEnd),
        ];
    }

    /**
     * @return array{sales: float, consultations: float, debts: float, total: float}
     */
    private function income(Carbon $start, Carbon $end): array
    {
        $sales = (float) Sale::query()->whereBetween('sold_at', [$start, $end])->sum('paid_amount');
        $consultations = (float) Visit::query()->whereBetween('consultation_paid_at', [$start, $end])->sum('consultation_paid');
        $debts = (float) DebtPayment::query()->whereBetween('paid_at', [$start, $end])->sum('amount');

        return [
            'sales' => $sales,
            'consultations' => $consultations,
            'debts' => $debts,
            'total' => round($sales + $consultations + $debts, 2),
        ];
    }

    /**
     * @return array{labels: array<int, string>, datasets: array<int, array<string, mixed>>}
     */
    private function dailyIncome(int $days): array
    {
        $start = today()->copy()->subDays($days - 1)->startOfDay();
        $end = today()->copy()->endOfDay();

        $rows = [
            'sales' => Sale::query()->whereBetween('sold_at', [$start, $end])
                ->selectRaw('DATE(sold_at) as day, SUM(paid_amount) as total')->groupBy('day')->pluck('total', 'day'),
            'consultations' => Visit::query()->whereBetween('consultation_paid_at', [$start, $end])
                ->selectRaw('DATE(consultation_paid_at) as day, SUM(consultation_paid) as total')->groupBy('day')->pluck('total', 'day'),
            'debts' => DebtPayment::query()->whereBetween('paid_at', [$start, $end])
                ->selectRaw('DATE(paid_at) as day, SUM(amount) as total')->groupBy('day')->pluck('total', 'day'),
        ];

        $labels = [];
        $values = ['sales' => [], 'consultations' => [], 'debts' => []];

        for ($day = $start->copy(); $day->lessThanOrEqualTo($end); $day->addDay()) {
            $key = $day->toDateString();
            $labels[] = $day->format('M j');

            foreach ($values as $name => $unused) {
                $values[$name][] = round((float) ($rows[$name][$key] ?? 0), 2);
            }
        }

        $names = ['sales' => 'Medicine sales', 'consultations' => 'Consultations', 'debts' => 'Debt payments'];

        $datasets = [];

        foreach ($values as $name => $data) {
            $datasets[] = [
                'label' => $names[$name],
                'data' => $data,
                'backgroundColor' => self::COLORS[$name],
                'borderRadius' => 3,
            ];
        }

        return ['labels' => $labels, 'datasets' => $datasets];
    }

    /**
     * @param  array<int, string>  $labels
     * @param  array<int, string>  $keys
     * @param  array<string, float>  $income
     * @return array{labels: array<int, string>, datasets: array<int, array<string, mixed>>}
     */
    private function doughnut(array $labels, array $keys, array $income): array
    {
        return [
            'labels' => $labels,
            'datasets' => [[
                'data' => array_map(fn (string $key): float => $income[$key], $keys),
                'backgroundColor' => array_map(fn (string $key): string => self::COLORS[$key], $keys),
            ]],
        ];
    }

    /**
     * @return array{labels: array<int, string>, datasets: array<int, array<string, mixed>>}
     */
    private function debtSources(Carbon $start, Carbon $end): array
    {
        $totals = DebtPayment::query()
            ->join('debts', 'debts.id', '=', 'debt_payments.debt_id')
            ->whereBetween('debt_payments.paid_at', [$start, $end])
            ->selectRaw('debts.source as source, SUM(debt_payments.amount) as total')
            ->groupBy('debts.source')
            ->pluck('total', 'source');

        $labels = [];
        $data = [];
        $colors = [];

        foreach (DebtSource::cases() as $source) {
            $labels[] = $source->label();
            $data[] = round((float) ($totals[$source->value] ?? 0), 2);
            $colors[] = self::COLORS[$source->value];
        }

        return [
            'labels' => $labels,
            'datasets' => [['data' => $data, 'backgroundColor' => $colors]],
        ];
    }

    /**
     * @return array{labels: array<int, string>, datasets: array<int, array<string, mixed>>}
     */
    private function topMedicines(Carbon $start, Carbon $end): array
    {
        $rows = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->whereBetween('sales.sold_at', [$start, $end])
            ->selectRaw('products.name as name, SUM(sale_items.line_total) as total')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        return [
            'labels' => $rows->pluck('name')->all(),
            'datasets' => [[
                'label' => 'Sales value',
                'data' => $rows->map(fn ($row) => round((float) $row->total, 2))->all(),
                'backgroundColor' => self::COLORS['sales'],
                'borderRadius' => 3,
            ]],
        ];
    }
}

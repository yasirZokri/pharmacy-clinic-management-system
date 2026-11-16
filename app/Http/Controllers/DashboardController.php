<?php

namespace App\Http\Controllers;

use App\Enums\VisitStatus;
use App\Models\Batch;
use App\Models\DebtPayment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Visit;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = today();

        return view('dashboard', [
            'stats' => [
                'sales_total' => (float) Sale::query()->whereDate('sold_at', $today)->sum('paid_amount'),
                'sales_count' => Sale::query()->whereDate('sold_at', $today)->count(),
                'consultation_income' => (float) Visit::query()
                    ->whereDate('visit_date', $today)
                    ->where('status', VisitStatus::Finished)
                    ->sum('consultation_paid'),
                'debt_payments_received' => (float) DebtPayment::query()->whereDate('paid_at', $today)->sum('amount'),
                'visits_today' => Visit::query()->whereDate('visit_date', $today)->count(),
                'waiting' => Visit::query()
                    ->whereDate('visit_date', $today)
                    ->where('status', VisitStatus::InProgress)
                    ->whereNull('doctor_id')
                    ->count(),
                'in_progress' => Visit::query()
                    ->whereDate('visit_date', $today)
                    ->where('status', VisitStatus::InProgress)
                    ->whereNotNull('doctor_id')
                    ->count(),
                'low_stock' => Product::query()->lowStock()->count(),
                'near_expiry' => Batch::query()->nearExpiry()->count(),
                'expired' => Batch::query()->expired()->count(),
            ],
        ]);
    }
}

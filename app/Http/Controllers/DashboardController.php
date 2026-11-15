<?php

namespace App\Http\Controllers;

use App\Enums\VisitStatus;
use App\Models\Batch;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Visit;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = today();

        $lowStock = Product::query()
            ->withStock()
            ->lowStock()
            ->orderBy('current_stock')
            ->limit(5)
            ->get();

        $nearExpiryBatches = Batch::query()
            ->nearExpiry()
            ->with('product')
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->limit(5)
            ->get();

        $expiredBatches = Batch::query()
            ->expired()
            ->with('product')
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->limit(5)
            ->get();

        return view('dashboard', [
            'stats' => [
                'sales_total' => (float) Sale::query()->whereDate('sold_at', $today)->sum('total_amount'),
                'sales_count' => Sale::query()->whereDate('sold_at', $today)->count(),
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
            'lowStock' => $lowStock,
            'nearExpiryBatches' => $nearExpiryBatches,
            'expiredBatches' => $expiredBatches,
        ]);
    }
}

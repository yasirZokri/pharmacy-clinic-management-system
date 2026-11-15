<?php

namespace App\Http\Controllers;

use App\Actions\DiscardStock;
use App\Http\Requests\DiscardStockRequest;
use App\Models\Batch;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('filter');
        $filter = in_array($filter, ['low', 'near-expiry', 'expired'], true) ? $filter : 'all';

        $query = Product::query()
            ->withStock()
            ->withNearestExpiry()
            ->withExpiredStock()
            ->orderBy('name');

        match ($filter) {
            'low' => $query->lowStock(),
            'near-expiry' => $query->nearExpiry(),
            'expired' => $query->hasExpiredStock(),
            default => null,
        };

        $expiredSummary = ['batches' => 0, 'quantity' => 0];

        if ($filter === 'expired') {
            $summary = Batch::query()
                ->expired()
                ->selectRaw('count(*) as batches, coalesce(sum(quantity_remaining), 0) as quantity')
                ->first();

            $expiredSummary = [
                'batches' => (int) $summary->batches,
                'quantity' => (int) $summary->quantity,
            ];
        }

        return view('stock.index', [
            'products' => $query->paginate(15)->withQueryString(),
            'filter' => $filter,
            'expiredSummary' => $expiredSummary,
            'counts' => [
                'low' => Product::query()->lowStock()->count(),
                'near_expiry' => Product::query()->nearExpiry()->count(),
                'expired' => Product::query()->hasExpiredStock()->count(),
            ],
        ]);
    }

    public function discardExpired(DiscardStockRequest $request, DiscardStock $discardStock): RedirectResponse
    {
        $result = $discardStock->expired(
            $request->movementType(),
            $request->user()->id,
            $request->movementNote(),
        );

        if ($result['batches'] === 0) {
            return back()->with('info', 'There is no expired stock to discard.');
        }

        return back()->with('status', "Discarded {$result['quantity']} units from {$result['batches']} expired batches.");
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Product;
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

        return view('stock.index', [
            'products' => $query->paginate(15)->withQueryString(),
            'filter' => $filter,
            'counts' => [
                'low' => Product::query()->lowStock()->count(),
                'near_expiry' => Product::query()->nearExpiry()->count(),
                'expired' => Product::query()->hasExpiredStock()->count(),
            ],
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTrustHolderRequest;
use App\Models\TrustHolder;
use App\Models\TrustTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrustHolderController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();

        return view('amanat.index', [
            'holders' => TrustHolder::query()
                ->search($search)
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'totalHeld' => TrustTransaction::totalHeld(),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('amanat.create');
    }

    public function store(StoreTrustHolderRequest $request): RedirectResponse
    {
        TrustHolder::create($request->validated());

        return redirect()->route('amanat.index')->with('status', 'Trust holder added.');
    }

    public function show(TrustHolder $holder): View
    {
        $holder->load(['transactions' => fn ($query) => $query->latest('transacted_at')->latest()]);

        return view('amanat.show', [
            'holder' => $holder,
            'balance' => $holder->balance(),
        ]);
    }

    public function destroy(TrustHolder $holder): RedirectResponse
    {
        if ($holder->transactions()->exists()) {
            return back()->with('error', 'This holder has transactions and cannot be deleted.');
        }

        $holder->delete();

        return redirect()->route('amanat.index')->with('status', 'Trust holder deleted.');
    }
}

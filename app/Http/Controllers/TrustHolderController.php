<?php

namespace App\Http\Controllers;

use App\Actions\DepositTrust;
use App\Http\Requests\StoreTrustHolderRequest;
use App\Models\TrustHolder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TrustHolderController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();
        $showAll = $request->boolean('show_all');

        return view('amanat.index', [
            'holders' => TrustHolder::query()
                ->search($search)
                ->when(! $showAll && $search === '', fn ($query) => $query->where('balance', '>', 0))
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'totalHeld' => (float) TrustHolder::query()->sum('balance'),
            'search' => $search,
            'showAll' => $showAll,
        ]);
    }

    public function create(): View
    {
        return view('amanat.create');
    }

    public function store(StoreTrustHolderRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $initialDeposit = $data['initial_deposit'] ?? null;
        unset($data['initial_deposit']);

        $holder = DB::transaction(function () use ($data, $initialDeposit) {
            $holder = TrustHolder::create($data);

            if ($initialDeposit !== null) {
                (new DepositTrust)->execute(
                    $holder->id,
                    (float) $initialDeposit,
                    today()->toDateString(),
                    'Opening deposit',
                );
            }

            return $holder;
        });

        return redirect()->route('amanat.show', $holder)->with('status', 'Trust holder added.');
    }

    public function show(TrustHolder $holder): View
    {
        $holder->load(['transactions' => fn ($query) => $query->latest('transacted_at')->latest()]);

        return view('amanat.show', [
            'holder' => $holder,
            'balance' => (float) $holder->balance,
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

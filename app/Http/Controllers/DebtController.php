<?php

namespace App\Http\Controllers;

use App\Actions\PayDebt;
use App\Exceptions\InvalidPaymentException;
use App\Http\Requests\StoreDebtPaymentRequest;
use App\Models\Debt;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DebtController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();
        $showAll = $request->boolean('all');
        $debtScope = fn (Builder $query) => $showAll ? $query : $query->open();

        $debtors = Patient::query()
            ->when($showAll, fn (Builder $query) => $query->whereHas('debts'))
            ->when(! $showAll, fn (Builder $query) => $query->whereHas('debts', fn (Builder $query) => $query->open()))
            ->search($search)
            ->withCount(['debts as debts_count' => $debtScope])
            ->withSum(['debts as debts_amount' => $debtScope], 'amount')
            ->withSum(['debts as debts_paid' => $debtScope], 'paid_amount')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('debts.index', [
            'debtors' => $debtors,
            'search' => $search,
            'showAll' => $showAll,
        ]);
    }

    public function show(Patient $patient): View
    {
        $debts = $patient->debts()
            ->with(['sale.items.product', 'visit', 'payments.user'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $totalRemaining = round(
            (float) $patient->debts()->open()->sum('amount')
            - (float) $patient->debts()->open()->sum('paid_amount'),
            2,
        );

        return view('debts.show', [
            'patient' => $patient,
            'debts' => $debts,
            'totalRemaining' => $totalRemaining,
            'openDebtsCount' => $patient->debts()->open()->count(),
        ]);
    }

    public function storePayment(
        StoreDebtPaymentRequest $request,
        Debt $debt,
        PayDebt $payDebt,
    ): RedirectResponse {
        try {
            $payDebt->execute(
                $debt->id,
                (float) $request->validated('amount'),
                $request->user()->id,
                $request->validated('note'),
            );
        } catch (InvalidPaymentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', 'Debt payment recorded.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Actions\CancelVisit;
use App\Actions\RegisterVisit;
use App\Exceptions\InvalidVisitTransitionException;
use App\Http\Requests\StoreVisitRequest;
use App\Models\Patient;
use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class QueueController extends Controller
{
    public function index(): View
    {
        return view('queue.index', [
            'visits' => Visit::query()
                ->whereDate('visit_date', today())
                ->with('patient')
                ->orderBy('created_at')
                ->get(),
            'patients' => Patient::query()
                ->orderBy('name')
                ->get(['id', 'name', 'phone']),
        ]);
    }

    public function store(StoreVisitRequest $request, RegisterVisit $registerVisit): RedirectResponse
    {
        $visit = $registerVisit->execute($request->validated());

        return redirect()->route('queue.index')->with('status', "Visit registered for {$visit->patient->name}.");
    }

    public function cancel(Visit $visit, CancelVisit $cancelVisit): RedirectResponse
    {
        try {
            $cancelVisit->execute($visit);
        } catch (InvalidVisitTransitionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('queue.index')->with('status', 'Visit cancelled.');
    }
}

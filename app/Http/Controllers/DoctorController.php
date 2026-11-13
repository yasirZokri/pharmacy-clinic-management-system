<?php

namespace App\Http\Controllers;

use App\Actions\CancelVisit;
use App\Actions\FinishVisit;
use App\Actions\StartVisit;
use App\Enums\VisitStatus;
use App\Exceptions\InvalidVisitTransitionException;
use App\Http\Requests\FinishVisitRequest;
use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DoctorController extends Controller
{
    public function index(): View
    {
        $current = Visit::query()
            ->where('status', VisitStatus::InProgress)
            ->whereNotNull('doctor_id')
            ->with('patient')
            ->orderBy('created_at')
            ->first();

        $waiting = Visit::query()
            ->whereDate('visit_date', today())
            ->where('status', VisitStatus::InProgress)
            ->whereNull('doctor_id')
            ->with('patient')
            ->orderBy('created_at')
            ->get();

        $next = $waiting->first();

        $previousVisits = $next
            ? $next->patient->visits()
                ->where('status', VisitStatus::Finished)
                ->orderByDesc('visit_date')
                ->orderByDesc('id')
                ->take(3)
                ->get()
            : collect();

        return view('doctor.index', [
            'waiting' => $waiting,
            'next' => $next,
            'current' => $current,
            'previousVisits' => $previousVisits,
        ]);
    }

    public function start(Visit $visit, Request $request, StartVisit $startVisit): RedirectResponse
    {
        try {
            $startVisit->execute($visit, $request->user()->id);
        } catch (InvalidVisitTransitionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('doctor.index')->with('status', 'Visit started.');
    }

    public function finish(FinishVisitRequest $request, Visit $visit, FinishVisit $finishVisit): RedirectResponse
    {
        try {
            $finishVisit->execute($visit, $request->string('prescription_text')->toString());
        } catch (InvalidVisitTransitionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('doctor.index')->with('status', 'Visit finished. You can print the prescription.');
    }

    public function cancel(Visit $visit, CancelVisit $cancelVisit): RedirectResponse
    {
        try {
            $cancelVisit->execute($visit);
        } catch (InvalidVisitTransitionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', 'Visit cancelled.');
    }
}

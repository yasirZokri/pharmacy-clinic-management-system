<?php

namespace App\Http\Controllers;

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
    public function index(Request $request): View
    {
        $waiting = Visit::query()
            ->whereDate('visit_date', today())
            ->where('status', VisitStatus::InProgress)
            ->with('patient')
            ->orderBy('created_at')
            ->get();

        $next = $waiting->first(
            fn (Visit $visit) => $visit->doctor_id === null,
        );

        $current = $waiting->first(
            fn (Visit $visit) => $visit->doctor_id === $request->user()->id,
        );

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
}

<?php

namespace App\Http\Controllers;

use App\Actions\CancelVisit;
use App\Actions\FinishVisit;
use App\Actions\StartVisit;
use App\Enums\VisitStatus;
use App\Exceptions\InvalidPaymentException;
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
        $finishedVisitId = $request->session()->get('just_finished_visit_id');
        $finishedVisit = $finishedVisitId ? Visit::query()->with('patient')->find($finishedVisitId) : null;

        $current = Visit::query()
            ->where('status', VisitStatus::InProgress)
            ->whereNotNull('doctor_id')
            ->with('patient')
            ->orderBy('created_at')
            ->first();

        $waiting = Visit::query()
            ->whereDate('visit_date', today())
            ->where('status', VisitStatus::Waiting)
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
            'finishedVisit' => $finishedVisit,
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
        $fee = round((float) ($request->validated('consultation_fee') ?? config('pharmacy.consultation_fee', 0)), 2);
        $paid = $request->validated('payment_status') === 'credit'
            ? round((float) ($request->validated('paid_now') ?? 0), 2)
            : $fee;

        try {
            $finishVisit->execute(
                $visit,
                $request->string('prescription_text')->toString(),
                $fee,
                $paid,
            );
        } catch (InvalidVisitTransitionException|InvalidPaymentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $message = 'Visit finished. You can print the prescription.';

        if ($fee > $paid) {
            $remaining = round($fee - $paid, 2);
            $message .= ' Consultation debt: '.config('pharmacy.currency.symbol').number_format($remaining, 2).'.';
        }

        return redirect()->route('doctor.index')
            ->with('status', $message)
            ->with('just_finished_visit_id', $visit->id);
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

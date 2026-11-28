<?php

namespace App\Http\Controllers;

use App\Enums\VisitStatus;
use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PrescriptionController extends Controller
{
    public function show(Visit $visit): View
    {
        abort_unless($visit->status === VisitStatus::Finished, 404);

        $visit->load('patient');

        return view('visits.prescription', ['visit' => $visit]);
    }

    public function paper(Visit $visit): View|RedirectResponse
    {
        if ($visit->status !== VisitStatus::Finished) {
            return back()->with('error', 'Only finished visits can be printed.');
        }

        $visit->load(['patient', 'doctor']);

        return view('visits.paper', ['visit' => $visit]);
    }
}

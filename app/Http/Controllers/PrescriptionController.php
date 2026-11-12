<?php

namespace App\Http\Controllers;

use App\Enums\VisitStatus;
use App\Models\Visit;
use Illuminate\View\View;

class PrescriptionController extends Controller
{
    public function show(Visit $visit): View
    {
        abort_unless($visit->status === VisitStatus::Finished, 404);

        $visit->load('patient');

        return view('visits.prescription', ['visit' => $visit]);
    }
}

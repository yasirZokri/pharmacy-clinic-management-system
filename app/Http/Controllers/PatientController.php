<?php

namespace App\Http\Controllers;

use App\Actions\RegisterVisit;
use App\Enums\VisitStatus;
use App\Http\Requests\StorePatientRequest;
use App\Http\Requests\StorePatientVisitRequest;
use App\Http\Requests\UpdatePatientRequest;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();

        $patients = Patient::query()
            ->search($search)
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('patients.index', [
            'patients' => $patients,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('patients.create');
    }

    public function suggest(Request $request): JsonResponse
    {
        $search = trim($request->string('search')->toString());

        if ($search === '') {
            return response()->json(['suggestions' => []]);
        }

        $escaped = addcslashes($search, '\\%_');

        $patients = Patient::query()
            ->where(fn ($query) => $query->where('name', 'like', "%{$escaped}%")
                ->orWhere('phone', 'like', "%{$escaped}%"))
            ->orderByRaw('case when name like ? then 0 else 1 end', ["{$escaped}%"])
            ->orderByRaw('case when phone like ? then 0 else 1 end', ["{$escaped}%"])
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'phone', 'age']);

        return response()->json(['suggestions' => $patients]);
    }

    public function quickStore(StorePatientRequest $request): JsonResponse
    {
        $patient = Patient::create($request->validated());

        return response()->json([
            'patient' => $patient->only(['id', 'name', 'phone', 'age']),
        ], 201);
    }

    public function store(StorePatientRequest $request): RedirectResponse
    {
        $patient = Patient::create($request->validated());

        return redirect()->route('patients.show', $patient)->with('status', 'Patient created.');
    }

    public function show(Patient $patient): View
    {
        return view('patients.show', [
            'patient' => $patient,
            'visits' => $patient->visits()
                ->orderByDesc('visit_date')
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString(),
        ]);
    }

    public function edit(Patient $patient): View
    {
        return view('patients.edit', ['patient' => $patient]);
    }

    public function update(UpdatePatientRequest $request, Patient $patient): RedirectResponse
    {
        $patient->update($request->validated());

        return redirect()->route('patients.show', $patient)->with('status', 'Patient updated.');
    }

    public function destroy(Patient $patient): RedirectResponse
    {
        if ($patient->debts()->open()->exists()) {
            return back()->with(
                'error',
                "{$patient->name} has an unpaid debt. Record the payment before deleting this patient.",
            );
        }

        $patient->delete();

        return redirect()->route('patients.index')->with('status', 'Patient deleted.');
    }

    public function storeVisit(
        StorePatientVisitRequest $request,
        Patient $patient,
        RegisterVisit $registerVisit,
    ): RedirectResponse {
        $hasActiveVisit = $patient->visits()
            ->whereIn('status', [VisitStatus::Waiting, VisitStatus::InProgress])
            ->whereDate('visit_date', today())
            ->exists();

        if ($hasActiveVisit) {
            return back()->with('error', "{$patient->name} already has an active visit today.");
        }

        $registerVisit->execute([
            'patient_id' => $patient->id,
            'complaint' => $request->validated('complaint'),
        ]);

        return back()->with('status', "Visit registered for {$patient->name}. The patient is now waiting for the doctor.");
    }
}

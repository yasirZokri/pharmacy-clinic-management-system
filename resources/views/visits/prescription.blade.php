<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Prescription &mdash; {{ $visit->patient->name }}</title>

        @vite(['resources/css/app.css'])
    </head>
    <body class="bg-gray-100 text-gray-900 print:bg-white">
        <div class="mx-auto mt-8 max-w-2xl bg-white p-8 shadow-sm print:mt-0 print:max-w-none print:p-0 print:shadow-none">
            <header class="flex items-start justify-between border-b border-gray-200 pb-4">
                <div>
                    <h1 class="text-xl font-semibold text-primary-700">{{ config('app.name') }}</h1>
                    <p class="mt-1 text-sm text-gray-500">Prescription</p>
                </div>

                <p class="text-sm text-gray-600">{{ $visit->visit_date->format('d M Y') }}</p>
            </header>

            <dl class="mt-4 grid gap-2 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Patient</dt>
                    <dd class="mt-0.5 font-medium text-gray-900">{{ $visit->patient->name }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Phone</dt>
                    <dd class="mt-0.5 text-gray-900">{{ $visit->patient->phone ?? '—' }}</dd>
                </div>
            </dl>

            <div class="mt-8">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Prescription</p>
                <div class="mt-2 whitespace-pre-line text-sm leading-7">{{ $visit->prescription_text }}</div>
            </div>

            <div class="mt-16 border-t border-gray-300 pt-2 text-sm text-gray-500">
                Doctor's signature
            </div>
        </div>

        <div class="mx-auto mb-8 mt-4 flex max-w-2xl gap-2 print:hidden">
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center justify-center rounded-md bg-brand-gradient px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-gradient-hover">
                Print
            </button>

            <a href="{{ route('doctor.index') }}"
               class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Back to doctor
            </a>
        </div>
    </body>
</html>

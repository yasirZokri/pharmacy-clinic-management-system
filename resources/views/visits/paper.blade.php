<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Visit paper &mdash; {{ $visit->patient->name }}</title>

        <style>
            @page { size: A5 portrait; margin: 10mm; }

            @media print {
                body, body * { color: #000 !important; background: #fff !important; }
            }
        </style>

        @vite(['resources/css/app.css'])
    </head>
    <body class="bg-gray-100 text-gray-900 print:bg-white print:text-black">
        <div class="mx-auto mb-4 flex max-w-[148mm] gap-2 print:hidden">
            <x-ui.button type="button" onclick="window.print()">Print</x-ui.button>
            <x-ui.button :href="route('doctor.index')" variant="secondary">Back</x-ui.button>
        </div>

        @php
            $pharmacyName = config('pharmacy.name');
            $address = config('pharmacy.address');
            $phone = config('pharmacy.phone');
            $logo = config('pharmacy.logo');
            $remaining = $visit->consultationRemaining();
        @endphp

        <main class="mx-auto flex min-h-[210mm] w-[148mm] flex-col border border-gray-300 bg-white p-[10mm] text-black shadow-sm print:my-0 print:min-h-0 print:w-auto print:border-0 print:p-0 print:shadow-none">
            <header class="border-b border-gray-300 pb-3 text-center">
                @if ($logo)
                    <img src="{{ asset($logo) }}" alt="{{ $pharmacyName }}" class="mx-auto mb-2 h-12 w-auto object-contain">
                @endif

                @if ($pharmacyName)
                    <h1 class="text-base font-semibold">{{ $pharmacyName }}</h1>
                @endif

                @if ($address)
                    <p class="mt-1 text-xs">{{ $address }}</p>
                @endif

                @if ($phone)
                    <p class="mt-1 text-xs">{{ $phone }}</p>
                @endif
            </header>

            <div class="mt-4 flex items-baseline justify-between gap-4 text-xs">
                <span><span class="text-gray-500">Date</span> {{ $visit->visit_date->format('d M Y') }}</span>
                <span class="text-right"><span class="text-gray-500">Doctor</span> {{ $visit->doctorName() }}</span>
            </div>

            <p class="mt-1 text-sm font-medium">{{ $visit->patient->name }}</p>

            <section class="mt-4 flex-1">
                <h2 class="text-sm font-semibold">Rx</h2>
                <div class="mt-2 whitespace-pre-line text-sm leading-relaxed">{{ $visit->prescription_text }}</div>
            </section>

            <section class="mt-4 border-t border-gray-300 pt-2 text-xs">
                <div class="flex justify-between gap-4">
                    <span>Consultation fee</span>
                    <span><x-ui.money :amount="$visit->consultation_fee" /></span>
                </div>

                <div class="mt-1 flex justify-between gap-4">
                    <span>Paid</span>
                    <span><x-ui.money :amount="$visit->consultation_paid" /></span>
                </div>

                @if ($remaining > 0)
                    <div class="mt-1 flex justify-between gap-4">
                        <span>Remaining (on credit)</span>
                        <span><x-ui.money :amount="$remaining" /></span>
                    </div>
                @else
                    <p class="mt-1 text-right font-medium">Paid in full</p>
                @endif
            </section>

            <footer class="mt-6 flex items-end justify-between gap-4 text-xs text-gray-500">
                <span>Printed {{ now()->format('d M Y H:i') }}</span>
                <div class="w-40 border-t border-gray-400 pt-1 text-center">Doctor signature</div>
            </footer>
        </main>
    </body>
</html>

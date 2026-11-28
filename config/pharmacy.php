<?php

return [
    'name' => env('PHARMACY_NAME', 'Pharmacy'),
    'address' => env('PHARMACY_ADDRESS', ''),
    'phone' => env('PHARMACY_PHONE', ''),
    'logo' => env('PHARMACY_LOGO'),
    'doctor_name' => env('PHARMACY_DOCTOR_NAME', ''),

    'currency' => [
        'code' => 'USD',
        'symbol' => '$',
    ],

    'near_expiry_days' => 90,

    'consultation_fee' => 0.00,
];

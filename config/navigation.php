<?php

return [
    [
        'label' => 'Dashboard',
        'route' => 'dashboard',
        'active' => 'dashboard',
    ],
    [
        'label' => 'Patients',
        'route' => 'patients.index',
        'active' => 'patients.*',
    ],
    [
        'label' => 'Queue',
        'route' => 'queue.index',
        'active' => 'queue.*',
    ],
    [
        'label' => 'Doctor',
        'route' => 'doctor.index',
        'active' => 'doctor.*',
    ],
    [
        'label' => 'Products',
        'route' => 'products.index',
        'active' => 'products.*',
    ],
    [
        'label' => 'Stock',
        'route' => 'stock.index',
        'active' => 'stock.*',
    ],
];

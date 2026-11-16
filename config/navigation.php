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
    [
        'label' => 'Sales',
        'route' => 'sales.create',
        'active' => 'sales.*',
    ],
    [
        'label' => 'Debts',
        'route' => 'debts.index',
        'active' => 'debts.*',
    ],
];

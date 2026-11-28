<?php

return [
    [
        'label' => 'Dashboard',
        'route' => 'dashboard',
        'active' => 'dashboard',
        'admin' => true,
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
    [
        'label' => 'Amanat',
        'route' => 'amanat.index',
        'active' => 'amanat.*',
        'admin' => true,
    ],
    [
        'label' => 'Users',
        'route' => 'users.index',
        'active' => 'users.*',
        'admin' => true,
        'icon' => 'users',
    ],
];

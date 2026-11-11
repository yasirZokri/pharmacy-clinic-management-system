<?php

return [
    [
        'label' => 'Dashboard',
        'route' => 'dashboard',
        'active' => 'dashboard',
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

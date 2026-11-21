<?php

namespace App\Http\Controllers;

use App\Support\DashboardStats;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardStats $dashboardStats): View
    {
        $range = $request->integer('range', 7);

        if (! in_array($range, [7, 30], true)) {
            $range = 7;
        }

        return view('dashboard', $dashboardStats->all($range));
    }
}

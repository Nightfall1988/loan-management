<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $loans = $request->user()->loans()
            ->withCount('payments')
            ->latest()
            ->limit(5)
            ->get();

        return view('dashboard', compact('loans'));
    }
}

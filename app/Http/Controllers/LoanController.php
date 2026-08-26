<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function index(Request $request): View
    {
        $loans = $request->user()->loans()
            ->withCount('payments')
            ->latest()
            ->paginate(10);

        return view('loans.index', compact('loans'));
    }

    public function show(Loan $loan): View
    {
        abort_unless(Gate::allows('view', $loan), 404);

        $loan->load('payments')
            ->loadCount('payments')
            ->loadSum('payments', 'total_payment');

        return view('loans.show', compact('loan'));
    }
}

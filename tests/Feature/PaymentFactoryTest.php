<?php

use App\Models\Loan;
use App\Models\Payment;

test('the default payment factory state is internally consistent', function () {
    $payment = Payment::factory()->create();

    expect($payment->total_payment)
        ->toBe(bcadd($payment->principal_amount, $payment->interest_amount, 2));
});

test('loan factory can attach a complete valid amortization schedule', function () {
    $loan = Loan::factory()->withSchedule()->create([
        'principal' => 1000,
        'annual_interest_rate' => 12,
        'term_months' => 12,
        'start_date' => '2026-01-15',
    ]);

    expect($loan->payments)->toHaveCount(12)
        ->and($loan->payments->last()->remaining_balance)->toBe('0.00')
        ->and($loan->monthly_payment)->not->toBeNull();
});

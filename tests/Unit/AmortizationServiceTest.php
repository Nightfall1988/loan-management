<?php

use App\Services\AmortizationService;
use Carbon\CarbonImmutable;

test('it calculates a standard amortization schedule', function () {
    $result = (new AmortizationService)->calculate(
        principal: 1000,
        annualInterestRate: 12,
        termMonths: 12,
        startDate: CarbonImmutable::parse('2026-01-15'),
    );

    expect($result['monthly_payment'])->toBe(88.85)
        ->and($result['schedule'])->toHaveCount(12)
        ->and($result['schedule'][0]['payment_date']->toDateString())->toBe('2026-02-15')
        ->and($result['schedule'][0]['interest_amount'])->toBe(10.0)
        ->and($result['schedule'][0]['principal_amount'])->toBe(78.85)
        ->and($result['schedule'][11]['remaining_balance'])->toBe(0.0);
});

test('it calculates equal zero interest payments and closes the balance', function () {
    $result = (new AmortizationService)->calculate(
        principal: 1000,
        annualInterestRate: 0,
        termMonths: 3,
        startDate: CarbonImmutable::parse('2026-01-31'),
    );

    expect($result['monthly_payment'])->toBe(333.33)
        ->and($result['schedule'][0]['total_payment'])->toBe(333.33)
        ->and($result['schedule'][2]['total_payment'])->toBe(333.34)
        ->and($result['schedule'][2]['remaining_balance'])->toBe(0.0);
});

test('it rejects invalid loan values', function (float $principal, float $rate, int $term) {
    expect(fn () => (new AmortizationService)->calculate(
        principal: $principal,
        annualInterestRate: $rate,
        termMonths: $term,
        startDate: CarbonImmutable::parse('2026-01-15'),
    ))->toThrow(InvalidArgumentException::class);
})->with([
    'zero principal' => [0, 5, 12],
    'negative rate' => [1000, -1, 12],
    'zero term' => [1000, 5, 0],
]);

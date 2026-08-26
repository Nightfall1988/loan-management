<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

class AmortizationService
{
    /**
     * @return array{monthly_payment: float, schedule: list<array{payment_number: int, payment_date: CarbonImmutable, principal_amount: float, interest_amount: float, total_payment: float, remaining_balance: float}>}
     */
    public function calculate(float $principal, float $annualInterestRate, int $termMonths, CarbonImmutable $startDate): array
    {
        if ($principal <= 0) {
            throw new InvalidArgumentException('The principal must be greater than zero.');
        }

        if ($annualInterestRate < 0) {
            throw new InvalidArgumentException('The annual interest rate cannot be negative.');
        }

        if ($termMonths <= 0) {
            throw new InvalidArgumentException('The term must be greater than zero months.');
        }

        $monthlyRate = $annualInterestRate / 100 / 12;
        $monthlyPayment = $monthlyRate === 0.0
            ? round($principal / $termMonths, 2)
            : round($principal * ($monthlyRate * (1 + $monthlyRate) ** $termMonths) / (((1 + $monthlyRate) ** $termMonths) - 1), 2);
        $remainingBalance = round($principal, 2);
        $schedule = [];

        for ($paymentNumber = 1; $paymentNumber <= $termMonths; $paymentNumber++) {
            $interestAmount = round($remainingBalance * $monthlyRate, 2);
            $principalAmount = round($monthlyPayment - $interestAmount, 2);

            if ($paymentNumber === $termMonths) {
                $principalAmount = $remainingBalance;
            }

            $totalPayment = round($principalAmount + $interestAmount, 2);
            $remainingBalance = round(max(0, $remainingBalance - $principalAmount), 2);

            $schedule[] = [
                'payment_number' => $paymentNumber,
                'payment_date' => $startDate->addMonthsNoOverflow($paymentNumber),
                'principal_amount' => $principalAmount,
                'interest_amount' => $interestAmount,
                'total_payment' => $totalPayment,
                'remaining_balance' => $remainingBalance,
            ];
        }

        return [
            'monthly_payment' => $monthlyPayment,
            'schedule' => $schedule,
        ];
    }
}

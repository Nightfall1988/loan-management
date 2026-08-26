<?php

namespace Database\Seeders;

use App\Models\Loan;
use App\Models\User;
use App\Services\AmortizationService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TestDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(AmortizationService $amortizationService): void
    {
        $user = User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $loans = [
            [
                'name' => 'Home improvement',
                'principal' => 25000,
                'annual_interest_rate' => 7.5,
                'term_months' => 60,
                'start_date' => '2026-01-15',
            ],
            [
                'name' => 'Equipment loan',
                'principal' => 8000,
                'annual_interest_rate' => 5.25,
                'term_months' => 36,
                'start_date' => '2026-02-01',
            ],
        ];

        foreach ($loans as $loanData) {
            $amortization = $amortizationService->calculate(
                principal: (float) $loanData['principal'],
                annualInterestRate: (float) $loanData['annual_interest_rate'],
                termMonths: $loanData['term_months'],
                startDate: CarbonImmutable::parse($loanData['start_date']),
            );

            $loan = Loan::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'name' => $loanData['name'],
                ],
                [...$loanData, 'monthly_payment' => $amortization['monthly_payment']],
            );

            $loan->payments()->delete();
            $loan->payments()->createMany($amortization['schedule']);
        }
    }
}

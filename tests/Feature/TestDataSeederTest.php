<?php

use App\Models\Loan;
use App\Models\Payment;
use App\Models\User;

test('the test data seeder creates a login user and complete schedules', function () {
    $this->seed();

    $user = User::query()->where('email', 'test@example.com')->firstOrFail();

    expect($user->loans)->toHaveCount(2)
        ->and(Loan::query()->whereBelongsTo($user)->withCount('payments')->pluck('payments_count')->all())
        ->toBe([60, 36])
        ->and(Payment::query()->count())->toBe(96);
});

test('the test data seeder is repeatable', function () {
    $this->seed();
    $this->seed();

    expect(User::query()->where('email', 'test@example.com')->count())->toBe(1)
        ->and(Loan::query()->count())->toBe(2)
        ->and(Payment::query()->count())->toBe(96);
});

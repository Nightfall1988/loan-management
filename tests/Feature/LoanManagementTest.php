<?php

use App\Models\Loan;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Volt\Volt;

test('a user can create a loan and its amortization schedule', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Volt::test('loans.index')
        ->set('name', 'Kitchen renovation')
        ->set('principal', '1000')
        ->set('annualInterestRate', '12')
        ->set('termMonths', '12')
        ->set('startDate', '2026-01-15')
        ->call('saveLoan')
        ->assertHasNoErrors();

    $loan = Loan::query()->whereBelongsTo($user)->firstOrFail();

    expect($loan->monthly_payment)->toBe('88.85')
        ->and($loan->payments)->toHaveCount(12)
        ->and($loan->payments->last()->remaining_balance)->toBe('0.00');
});

test('a user can update and delete only their own loans', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $loan = Loan::factory()->for($user)->create([
        'name' => 'Original loan',
        'principal' => 1000,
        'annual_interest_rate' => 0,
        'term_months' => 2,
        'start_date' => CarbonImmutable::parse('2026-01-15'),
    ]);
    $otherLoan = Loan::factory()->for($otherUser)->create();

    $this->actingAs($user);

    Volt::test('loans.index')
        ->call('editLoan', $loan->id)
        ->set('name', 'Updated loan')
        ->set('principal', '2000')
        ->call('saveLoan')
        ->assertHasNoErrors();

    expect(fn () => Volt::test('loans.index')->call('deleteLoan', $otherLoan->id))
        ->toThrow(ModelNotFoundException::class);

    expect($loan->refresh()->name)->toBe('Updated loan')
        ->and($loan->payments)->toHaveCount(2)
        ->and($otherLoan->fresh())->not->toBeNull();
});

test('a user can view their schedule but not another users schedule', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $loan = Loan::factory()->for($user)->create();
    $otherLoan = Loan::factory()->for($otherUser)->create();
    Payment::factory()->for($loan)->create();

    $this->actingAs($user);

    $this->get(route('loans.schedule', $loan))->assertOk();
    $this->get(route('loans.schedule', $otherLoan))->assertForbidden();
});

test('a user can list and view their loans through the controller', function () {
    $user = User::factory()->create();
    $loan = Loan::factory()->for($user)->create(['name' => 'Controller loan']);

    $this->actingAs($user);

    $this->get(route('loans.index'))
        ->assertOk()
        ->assertSee('Controller loan');

    $this->get(route('loans.show', $loan))
        ->assertOk()
        ->assertSee('Controller loan')
        ->assertSee('Loan information');
});

test('the loan controller does not show another users loan', function () {
    $user = User::factory()->create();
    $otherLoan = Loan::factory()->create();

    $this->actingAs($user);

    $this->get(route('loans.show', $otherLoan))->assertNotFound();
});

test('the loan controller paginates results', function () {
    $user = User::factory()->create();
    Loan::factory()->count(15)->for($user)->create();

    $this->actingAs($user);

    $this->get(route('loans.index'))
        ->assertOk()
        ->assertViewHas('loans', fn ($loans) => $loans instanceof LengthAwarePaginator
            && $loans->perPage() === 10
            && $loans->total() === 15);
});

test('the dashboard displays only the authenticated users loans', function () {
    $user = User::factory()->create();
    $loan = Loan::factory()->for($user)->create(['name' => 'Dashboard loan']);
    Loan::factory()->create(['name' => 'Hidden loan']);

    $this->actingAs($user);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Dashboard loan')
        ->assertDontSee('Hidden loan');
});

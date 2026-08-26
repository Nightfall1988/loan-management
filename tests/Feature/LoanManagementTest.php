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

test('a user can list and view their loans', function () {
    $user = User::factory()->create();
    $loan = Loan::factory()->for($user)->create(['name' => 'Controller loan']);

    $this->actingAs($user);

    $this->get(route('loans.index'))
        ->assertOk()
        ->assertSee('Controller loan');

    $this->get(route('loans.show', $loan))
        ->assertOk()
        ->assertSee('Controller loan')
        ->assertSee('Loan information')
        ->assertSee(route('loans.index', ['edit' => $loan->id]));
});

test('the loans show page does not display another users loan', function () {
    $user = User::factory()->create();
    $otherLoan = Loan::factory()->create();

    $this->actingAs($user);

    $this->get(route('loans.show', $otherLoan))->assertNotFound();
});

test('the volt loans management page paginates results', function () {
    $user = User::factory()->create();
    Loan::factory()->count(8)->for($user)->create();

    $this->actingAs($user);

    $loans = Volt::test('loans.index')->instance()->loans();

    expect($loans)->toBeInstanceOf(LengthAwarePaginator::class)
        ->and($loans->perPage())->toBe(6)
        ->and($loans->total())->toBe(8);
});

test('visiting the manage page with an edit query parameter pre-fills that loan', function () {
    $user = User::factory()->create();
    $loan = Loan::factory()->for($user)->create([
        'name' => 'Deep-linked loan',
        'principal' => 5000,
        'annual_interest_rate' => 4.5,
        'term_months' => 24,
        'start_date' => CarbonImmutable::parse('2026-02-01'),
    ]);

    $this->actingAs($user);

    Volt::test('loans.index', ['editingLoanId' => $loan->id])
        ->assertSet('editingLoanId', $loan->id)
        ->assertSet('name', 'Deep-linked loan')
        ->assertSet('principal', '5000.00')
        ->assertSet('termMonths', '24');
});

test('an edit query parameter for another users loan is ignored', function () {
    $user = User::factory()->create();
    $otherLoan = Loan::factory()->create();

    $this->actingAs($user);

    Volt::test('loans.index', ['editingLoanId' => $otherLoan->id])
        ->assertSet('editingLoanId', null)
        ->assertSet('name', '');
});

test('the loan form rejects invalid input', function (array $overrides, string $expectedErrorField) {
    $user = User::factory()->create();
    $this->actingAs($user);

    $data = array_merge([
        'name' => 'Valid loan',
        'principal' => '1000',
        'annualInterestRate' => '5',
        'termMonths' => '12',
        'startDate' => '2026-01-15',
    ], $overrides);

    $component = Volt::test('loans.index');

    foreach ($data as $property => $value) {
        $component->set($property, $value);
    }

    $component->call('saveLoan')->assertHasErrors([$expectedErrorField]);

    expect(Loan::query()->count())->toBe(0);
})->with([
    'empty name' => [['name' => ''], 'name'],
    'name too long' => [['name' => str_repeat('a', 256)], 'name'],
    'zero principal' => [['principal' => '0'], 'principal'],
    'negative principal' => [['principal' => '-100'], 'principal'],
    'non-numeric principal' => [['principal' => 'abc'], 'principal'],
    'negative interest rate' => [['annualInterestRate' => '-1'], 'annualInterestRate'],
    'interest rate over 100' => [['annualInterestRate' => '150'], 'annualInterestRate'],
    'zero term' => [['termMonths' => '0'], 'termMonths'],
    'negative term' => [['termMonths' => '-5'], 'termMonths'],
    'term over max' => [['termMonths' => '601'], 'termMonths'],
    'invalid start date' => [['startDate' => 'not-a-date'], 'startDate'],
    'empty start date' => [['startDate' => ''], 'startDate'],
]);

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

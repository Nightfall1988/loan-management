<?php

namespace App\Policies;

use App\Models\Loan;
use App\Models\User;

/**
 * Used for the read-only paths: the loans.show and loans.schedule Volt
 * components' mount(). The loans.index CRUD component (saveLoan,
 * editLoan, deleteLoan) intentionally does not use this policy - it
 * authorizes ownership via Auth::user()->loans()->findOrFail(...), which
 * throws ModelNotFoundException for another user's loan instead of a 403.
 * That behavior is deliberate and tested (LoanManagementTest), so it was
 * kept as-is rather than switched to Gate::authorize().
 */
class LoanPolicy
{
    /**
     * Determine whether the user can view the loan.
     */
    public function view(User $user, Loan $loan): bool
    {
        return $user->id === $loan->user_id;
    }

    /**
     * Determine whether the user can update the loan.
     */
    public function update(User $user, Loan $loan): bool
    {
        return $user->id === $loan->user_id;
    }

    /**
     * Determine whether the user can delete the loan.
     */
    public function delete(User $user, Loan $loan): bool
    {
        return $user->id === $loan->user_id;
    }
}

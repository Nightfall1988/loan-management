<?php

use App\Models\Loan;
use App\Services\AmortizationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

new #[Layout('components.layouts.app')] class extends Component
{
    use WithPagination;

    public string $name = '';

    public string $principal = '';

    public string $annualInterestRate = '';

    public string $termMonths = '';

    public string $startDate = '';

    #[Url(as: 'edit', except: null)]
    public ?int $editingLoanId = null;

    public function mount(): void
    {
        $this->startDate = now()->toDateString();

        // Supports deep-linking here from the show/schedule pages' "Edit
        // loan" buttons (?edit={loan}). An invalid or another user's loan
        // id is silently ignored rather than aborting the whole page.
        if ($this->editingLoanId !== null) {
            $loan = Auth::user()->loans()->find($this->editingLoanId);

            if ($loan) {
                $this->populateForm($loan);
            } else {
                $this->editingLoanId = null;
            }
        }
    }

    /**
     * saveLoan()/editLoan()/deleteLoan() below intentionally authorize
     * ownership via Auth::user()->loans()->findOrFail(...) rather than
     * LoanPolicy: a mutation against another user's loan throws
     * ModelNotFoundException here (tested in LoanManagementTest), whereas
     * Gate::authorize() would raise a 403. This is a deliberate, narrower
     * decision for this component, not an oversight - see LoanPolicy.
     */
    #[Computed]
    public function loans()
    {
        return Auth::user()->loansForListing()->paginate(6);
    }

    public function saveLoan(AmortizationService $amortizationService): void
    {
        $wasEditing = $this->editingLoanId !== null;

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'principal' => ['required', 'numeric', 'min:0.01'],
            'annualInterestRate' => ['required', 'numeric', 'min:0', 'max:100'],
            'termMonths' => ['required', 'integer', 'min:1', 'max:600'],
            'startDate' => ['required', 'date'],
        ]);

        $loan = $this->editingLoanId
            ? Auth::user()->loans()->findOrFail($this->editingLoanId)
            : new Loan(['user_id' => Auth::id()]);

        $amortization = $amortizationService->calculate(
            principal: (float) $validated['principal'],
            annualInterestRate: (float) $validated['annualInterestRate'],
            termMonths: (int) $validated['termMonths'],
            startDate: \Carbon\CarbonImmutable::parse($validated['startDate']),
        );

        DB::transaction(function () use ($loan, $validated, $amortization): void {
            $loan->fill([
                'name' => $validated['name'],
                'principal' => $validated['principal'],
                'annual_interest_rate' => $validated['annualInterestRate'],
                'term_months' => $validated['termMonths'],
                'start_date' => $validated['startDate'],
                'monthly_payment' => $amortization['monthly_payment'],
            ])->save();

            $loan->payments()->delete();
            $loan->payments()->createMany(array_map(
                fn (array $payment): array => [
                    'payment_number' => $payment['payment_number'],
                    'payment_date' => $payment['payment_date'],
                    'principal_amount' => $payment['principal_amount'],
                    'interest_amount' => $payment['interest_amount'],
                    'total_payment' => $payment['total_payment'],
                    'remaining_balance' => $payment['remaining_balance'],
                ],
                $amortization['schedule'],
            ));
        });

        $this->resetForm();
        unset($this->loans);
        session()->flash('status', $wasEditing ? 'Loan updated.' : 'Loan created.');
    }

    public function editLoan(int $loanId): void
    {
        $loan = Auth::user()->loans()->findOrFail($loanId);

        $this->populateForm($loan);
    }

    private function populateForm(Loan $loan): void
    {
        $this->editingLoanId = $loan->id;
        $this->name = $loan->name;
        $this->principal = (string) $loan->principal;
        $this->annualInterestRate = (string) $loan->annual_interest_rate;
        $this->termMonths = (string) $loan->term_months;
        $this->startDate = $loan->start_date->toDateString();
    }

    public function deleteLoan(int $loanId): void
    {
        Auth::user()->loans()->findOrFail($loanId)->delete();
        unset($this->loans);
        session()->flash('status', 'Loan deleted.');
    }

    public function resetForm(): void
    {
        $this->reset(['name', 'principal', 'annualInterestRate', 'termMonths', 'editingLoanId']);
        $this->startDate = now()->toDateString();
        $this->resetValidation();
    }
};
?>

<div class="mx-auto flex w-full max-w-7xl flex-col gap-8 px-4 py-8 sm:px-6 lg:px-8">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <flux:heading size="xl">Loans</flux:heading>
            <flux:text class="mt-1">Create loans and generate their complete amortization schedules.</flux:text>
        </div>
        <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">{{ $this->loans->count() }} {{ Str::plural('loan', $this->loans->count()) }}</flux:text>
    </div>

    @if (session('status'))
        <flux:callout variant="success" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif

    <div class="grid gap-8 lg:grid-cols-[minmax(20rem,0.8fr)_minmax(0,1.4fr)]">
        <flux:card class="h-fit">
            <flux:heading size="lg">{{ $editingLoanId ? 'Edit loan' : 'New loan' }}</flux:heading>
            <form wire:submit="saveLoan" class="mt-6 grid gap-4">
                <flux:input wire:model="name" label="Loan name" placeholder="Home improvement" required />
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="principal" label="Loan amount" type="number" step="0.01" min="0.01" placeholder="25000.00" required />
                    <flux:input wire:model="annualInterestRate" label="Annual interest rate" type="number" step="0.0001" min="0" max="100" placeholder="7.5" required />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="termMonths" label="Term (months)" type="number" min="1" max="600" placeholder="60" required />
                    <flux:input wire:model="startDate" label="Loan start date" type="date" required />
                </div>
                <div class="flex flex-wrap gap-3 pt-2">
                    <flux:button variant="primary" type="submit" icon="calculator">{{ $editingLoanId ? 'Regenerate schedule' : 'Create loan' }}</flux:button>
                    @if ($editingLoanId)
                        <flux:button type="button" wire:click="resetForm">Cancel</flux:button>
                    @endif
                </div>
            </form>
        </flux:card>

        <div class="grid content-start gap-4">
            @forelse ($this->loans as $loan)
                <flux:card wire:key="loan-{{ $loan->id }}" class="overflow-hidden">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <flux:heading size="lg">{{ $loan->name }}</flux:heading>
                            <flux:text class="mt-1">{{ $loan->term_months }} months · {{ $loan->annual_interest_rate }}% annual interest</flux:text>
                        </div>
                        <flux:text class="text-xl font-semibold text-zinc-950 dark:text-white">{{ Number::currency((float) $loan->principal, 'USD') }}</flux:text>
                    </div>
                    <div class="mt-5 grid gap-4 border-t border-zinc-200 pt-5 sm:grid-cols-3 dark:border-zinc-700">
                        <div><flux:text class="text-xs uppercase tracking-wide">Monthly payment</flux:text><flux:text class="mt-1 font-medium">{{ Number::currency((float) $loan->monthly_payment, 'USD') }}</flux:text></div>
                        <div><flux:text class="text-xs uppercase tracking-wide">First payment</flux:text><flux:text class="mt-1 font-medium">{{ $loan->start_date->addMonth()->format('M j, Y') }}</flux:text></div>
                        <div><flux:text class="text-xs uppercase tracking-wide">Payments</flux:text><flux:text class="mt-1 font-medium">{{ $loan->payments_count }}</flux:text></div>
                    </div>
                    <div class="mt-5 flex flex-wrap gap-2">
                        <flux:button size="sm" variant="primary" icon="table-cells" :href="route('loans.schedule', $loan)" wire:navigate>View schedule</flux:button>
                        <flux:button size="sm" icon="pencil-square" wire:click="editLoan({{ $loan->id }})">Edit</flux:button>
                        <flux:button size="sm" variant="danger" icon="trash" wire:click="deleteLoan({{ $loan->id }})" wire:confirm="Delete this loan and its payment schedule?">Delete</flux:button>
                    </div>
                </flux:card>
            @empty
                <flux:card class="border-dashed text-center">
                    <flux:heading size="lg">No loans yet</flux:heading>
                    <flux:text class="mt-2">Use the form to create your first amortization schedule.</flux:text>
                </flux:card>
            @endforelse

            {{ $this->loans->links() }}
        </div>
    </div>
</div>
<?php

use App\Models\Loan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('components.layouts.app')] class extends Component
{
    public Loan $loan;

    public function mount(Loan $loan): void
    {
        abort_unless(Gate::allows('view', $loan), 403);
        $this->loan = $loan->load('payments');
    }
};
?>

<div class="mx-auto flex w-full max-w-7xl flex-col gap-8 px-4 py-8 sm:px-6 lg:px-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <flux:button variant="ghost" size="sm" icon="arrow-left" :href="route('loans.index')" wire:navigate>Back to loans</flux:button>
            <flux:heading size="xl" class="mt-3">{{ $loan->name }}</flux:heading>
            <flux:text class="mt-1">Loan started {{ $loan->start_date->format('M j, Y') }} · first payment {{ $loan->payments->first()?->payment_date?->format('M j, Y') ?? 'not generated' }}</flux:text>
        </div>
        <flux:button icon="pencil-square" :href="route('loans.index', ['edit' => $loan->id])" wire:navigate>Edit loan</flux:button>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <flux:card><flux:text class="text-xs uppercase tracking-wide">Principal</flux:text><flux:heading size="lg" class="mt-2">{{ Number::currency((float) $loan->principal, 'USD') }}</flux:heading></flux:card>
        <flux:card><flux:text class="text-xs uppercase tracking-wide">Annual rate</flux:text><flux:heading size="lg" class="mt-2">{{ $loan->annual_interest_rate }}%</flux:heading></flux:card>
        <flux:card><flux:text class="text-xs uppercase tracking-wide">Monthly payment</flux:text><flux:heading size="lg" class="mt-2">{{ Number::currency((float) $loan->monthly_payment, 'USD') }}</flux:heading></flux:card>
        <flux:card><flux:text class="text-xs uppercase tracking-wide">Total scheduled</flux:text><flux:heading size="lg" class="mt-2">{{ Number::currency((float) $loan->payments->sum('total_payment'), 'USD') }}</flux:heading></flux:card>
    </div>

    <flux:card class="overflow-hidden p-0">
        <div class="overflow-x-auto">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Payment</flux:table.column>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Principal</flux:table.column>
                    <flux:table.column>Interest</flux:table.column>
                    <flux:table.column>Total payment</flux:table.column>
                    <flux:table.column>Remaining balance</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($loan->payments as $payment)
                        <flux:table.row wire:key="payment-{{ $payment->id }}">
                            <flux:table.cell class="font-medium">{{ $payment->payment_number }}</flux:table.cell>
                            <flux:table.cell>{{ $payment->payment_date->format('M j, Y') }}</flux:table.cell>
                            <flux:table.cell>{{ Number::currency((float) $payment->principal_amount, 'USD') }}</flux:table.cell>
                            <flux:table.cell>{{ Number::currency((float) $payment->interest_amount, 'USD') }}</flux:table.cell>
                            <flux:table.cell class="font-medium">{{ Number::currency((float) $payment->total_payment, 'USD') }}</flux:table.cell>
                            <flux:table.cell>{{ Number::currency((float) $payment->remaining_balance, 'USD') }}</flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </div>
    </flux:card>
</div>
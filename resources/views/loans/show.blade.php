<x-layouts.app>
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-8 px-4 py-8 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <flux:button variant="ghost" size="sm" icon="arrow-left" :href="route('loans.index')" wire:navigate>Back to loans</flux:button>
                <flux:heading size="xl" class="mt-3">{{ $loan->name }}</flux:heading>
                <flux:text class="mt-1">Loan details and payment schedule summary.</flux:text>
            </div>
            <flux:button variant="primary" icon="table-cells" :href="route('loans.schedule', $loan)" wire:navigate>View schedule</flux:button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <flux:card><flux:text class="text-xs uppercase tracking-wide">Principal</flux:text><flux:heading size="lg" class="mt-2">{{ Number::currency((float) $loan->principal, 'USD') }}</flux:heading></flux:card>
            <flux:card><flux:text class="text-xs uppercase tracking-wide">Annual rate</flux:text><flux:heading size="lg" class="mt-2">{{ $loan->annual_interest_rate }}%</flux:heading></flux:card>
            <flux:card><flux:text class="text-xs uppercase tracking-wide">Term</flux:text><flux:heading size="lg" class="mt-2">{{ $loan->term_months }} months</flux:heading></flux:card>
            <flux:card><flux:text class="text-xs uppercase tracking-wide">Monthly payment</flux:text><flux:heading size="lg" class="mt-2">{{ Number::currency((float) $loan->monthly_payment, 'USD') }}</flux:heading></flux:card>
        </div>

        <flux:card>
            <flux:heading size="lg">Loan information</flux:heading>
            <dl class="mt-6 grid gap-5 sm:grid-cols-2">
                <div><flux:text class="text-xs uppercase tracking-wide">Start date</flux:text><flux:text class="mt-1">{{ $loan->start_date->format('M j, Y') }}</flux:text></div>
                <div><flux:text class="text-xs uppercase tracking-wide">Scheduled payments</flux:text><flux:text class="mt-1">{{ $loan->payments_count }}</flux:text></div>
                <div><flux:text class="text-xs uppercase tracking-wide">Total scheduled</flux:text><flux:text class="mt-1">{{ Number::currency((float) $loan->payments_sum_total_payment, 'USD') }}</flux:text></div>
                <div><flux:text class="text-xs uppercase tracking-wide">Final payment date</flux:text><flux:text class="mt-1">{{ $loan->payments->last()?->payment_date?->format('M j, Y') ?? 'Not generated' }}</flux:text></div>
            </dl>
        </flux:card>
    </div>
</x-layouts.app>

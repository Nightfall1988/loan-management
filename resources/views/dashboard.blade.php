<x-layouts.app>
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-8 px-4 py-8 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <flux:heading size="xl">Dashboard</flux:heading>
                <flux:text class="mt-1">A quick view of your loan portfolio.</flux:text>
            </div>
            <flux:button variant="primary" icon="plus" :href="route('loans.manage')" wire:navigate>New loan</flux:button>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <flux:card><flux:text class="text-xs uppercase tracking-wide">Total loans</flux:text><flux:heading size="lg" class="mt-2">{{ $loans->count() }}</flux:heading></flux:card>
            <flux:card><flux:text class="text-xs uppercase tracking-wide">Total principal</flux:text><flux:heading size="lg" class="mt-2">{{ Number::currency((float) $loans->sum('principal'), 'USD') }}</flux:heading></flux:card>
            <flux:card><flux:text class="text-xs uppercase tracking-wide">Scheduled payments</flux:text><flux:heading size="lg" class="mt-2">{{ $loans->sum('payments_count') }}</flux:heading></flux:card>
        </div>

        <div class="flex flex-col gap-4">
            <div class="flex items-center justify-between gap-4">
                <flux:heading size="lg">Recent loans</flux:heading>
                <flux:button variant="ghost" size="sm" :href="route('loans.index')" wire:navigate>View all</flux:button>
            </div>

            <flux:card class="overflow-hidden p-0">
                <div class="overflow-x-auto">
                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column>Loan</flux:table.column>
                            <flux:table.column>Principal</flux:table.column>
                            <flux:table.column>Monthly payment</flux:table.column>
                            <flux:table.column>Payments</flux:table.column>
                            <flux:table.column></flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @forelse ($loans as $loan)
                                <flux:table.row wire:key="dashboard-loan-{{ $loan->id }}">
                                    <flux:table.cell class="font-medium">{{ $loan->name }}</flux:table.cell>
                                    <flux:table.cell>{{ Number::currency((float) $loan->principal, 'USD') }}</flux:table.cell>
                                    <flux:table.cell>{{ Number::currency((float) $loan->monthly_payment, 'USD') }}</flux:table.cell>
                                    <flux:table.cell>{{ $loan->payments_count }}</flux:table.cell>
                                    <flux:table.cell><flux:button size="sm" icon="arrow-top-right-on-square" :href="route('loans.show', $loan)" wire:navigate>View</flux:button></flux:table.cell>
                                </flux:table.row>
                            @empty
                                <flux:table.row>
                                    <flux:table.cell colspan="5" class="py-12 text-center">
                                        <flux:heading size="lg">No loans yet</flux:heading>
                                        <flux:text class="mt-2">Create your first loan to see it here.</flux:text>
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforelse
                        </flux:table.rows>
                    </flux:table>
                </div>
            </flux:card>
        </div>
    </div>
</x-layouts.app>

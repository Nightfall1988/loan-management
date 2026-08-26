<x-layouts.app>
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-8 px-4 py-8 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <flux:heading size="xl">Loans</flux:heading>
                <flux:text class="mt-1">Review all loans and open their payment schedules.</flux:text>
            </div>
            <flux:button variant="primary" icon="plus" :href="route('loans.manage')" wire:navigate>Manage loans</flux:button>
        </div>

        <flux:card class="overflow-hidden p-0">
            <div class="overflow-x-auto">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>Loan</flux:table.column>
                        <flux:table.column>Principal</flux:table.column>
                        <flux:table.column>Rate</flux:table.column>
                        <flux:table.column>Term</flux:table.column>
                        <flux:table.column>Monthly payment</flux:table.column>
                        <flux:table.column></flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($loans as $loan)
                            <flux:table.row wire:key="loan-{{ $loan->id }}">
                                <flux:table.cell>
                                    <div class="font-medium">{{ $loan->name }}</div>
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $loan->start_date->format('M j, Y') }}</div>
                                </flux:table.cell>
                                <flux:table.cell>{{ Number::currency((float) $loan->principal, 'USD') }}</flux:table.cell>
                                <flux:table.cell>{{ $loan->annual_interest_rate }}%</flux:table.cell>
                                <flux:table.cell>{{ $loan->term_months }} months</flux:table.cell>
                                <flux:table.cell>{{ Number::currency((float) $loan->monthly_payment, 'USD') }}</flux:table.cell>
                                <flux:table.cell>
                                    <flux:button size="sm" icon="arrow-top-right-on-square" :href="route('loans.show', $loan)" wire:navigate>View</flux:button>
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="6" class="py-12 text-center">
                                    <flux:heading size="lg">No loans found</flux:heading>
                                    <flux:text class="mt-2">Create a loan to see it in this list.</flux:text>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </div>
        </flux:card>

        {{ $loans->links() }}
    </div>
</x-layouts.app>

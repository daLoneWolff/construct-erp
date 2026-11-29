<div class="space-y-5">
    @if (! $contractor)
        <x-empty-state
            title="{{ __('Contractor account not linked') }}"
            description="{{ __('Your login is not linked to a contractor record yet. Please contact your company admin.') }}"
        />
    @else
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="space-y-1">
                <flux:heading size="xl">{{ __('My site reports') }}</flux:heading>
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Submit daily site reports for your assigned tasks. Admin can review them on the project.') }}
                </flux:text>
            </div>

            <flux:button variant="primary" icon="plus" :href="route('portal.dsr.create')" wire:navigate>
                {{ __('New site report') }}
            </flux:button>
        </div>

        <x-panel title="{{ __('Submitted reports') }}" flush>
            @if ($reports->isEmpty())
                <div class="px-5 py-6">
                    <x-empty-state
                        title="{{ __('No site reports yet') }}"
                        description="{{ __('Submit your first site report with photos and details for the task you worked on.') }}"
                    />
                </div>
            @else
                <div class="overflow-x-auto">
                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column>{{ __('Date') }}</flux:table.column>
                            <flux:table.column>{{ __('Project / Task') }}</flux:table.column>
                            <flux:table.column>{{ __('Weather') }}</flux:table.column>
                            <flux:table.column align="end" class="text-right">{{ __('Manpower') }}</flux:table.column>
                            <flux:table.column align="end" class="text-right">{{ __('Files') }}</flux:table.column>
                            <flux:table.column>{{ __('Status') }}</flux:table.column>
                        </flux:table.columns>

                        <flux:table.rows>
                            @foreach ($reports as $report)
                                <flux:table.row :key="$report->id">
                                    <flux:table.cell>
                                        <div class="font-medium text-zinc-900 dark:text-zinc-100">
                                            <x-date :date="$report->report_date" />
                                        </div>
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $report->project?->name ?? __('Project') }}</div>
                                        <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                            {{ $report->projectJob?->title ?? __('No task selected') }}
                                        </div>
                                    </flux:table.cell>
                                    <flux:table.cell>{{ $report->weather }}</flux:table.cell>
                                    <flux:table.cell class="text-right tabular-nums">{{ $report->manpower_total }}</flux:table.cell>
                                    <flux:table.cell class="text-right tabular-nums">{{ $report->photos->count() }}</flux:table.cell>
                                    <flux:table.cell>
                                        <x-status-badge :tone="match ($report->status) {
                                            \App\Enums\DsrStatus::Approved => 'success',
                                            \App\Enums\DsrStatus::Rejected => 'danger',
                                            default => 'warning',
                                        }">
                                            {{ str($report->status->value)->title() }}
                                        </x-status-badge>
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                </div>

                @if ($reports->hasPages())
                    <div class="border-t border-border px-5 py-3">
                        {{ $reports->links() }}
                    </div>
                @endif
            @endif
        </x-panel>
    @endif
</div>

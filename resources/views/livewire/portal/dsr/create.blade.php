<div class="space-y-5">
    @if (! $contractor)
        <x-empty-state
            title="{{ __('Contractor account not linked') }}"
            description="{{ __('Your login is not linked to a contractor record yet. Please contact your company admin.') }}"
        />
    @else
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="space-y-1">
                <flux:heading size="xl">{{ __('New site report') }}</flux:heading>
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Select the task you worked on, add details, and upload photos/files for admin review.') }}
                </flux:text>
            </div>

            <flux:button variant="ghost" :href="route('portal.dsr.index')" wire:navigate>
                {{ __('Back to reports') }}
            </flux:button>
        </div>

        <form wire:submit="save" class="space-y-5">
            <x-panel title="{{ __('Report details') }}">
                <flux:text class="mb-4 text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('One report per project per day. Choose the task this work belongs to.') }}
                </flux:text>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model="projectJobId" :label="__('Task / Project')" required>
                        <flux:select.option value="">{{ __('Select assigned task') }}</flux:select.option>
                        @foreach ($jobs as $job)
                            <flux:select.option :value="$job->id">
                                {{ $job->project?->code ? $job->project->code.' - ' : '' }}{{ $job->project?->name ?? __('Project') }}: {{ $job->title }}
                            </flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:input wire:model="reportDate" type="date" :label="__('Report date')" max="{{ today()->toDateString() }}" required />

                    <flux:select wire:model="weather" :label="__('Weather')">
                        @foreach ($weatherOptions as $option)
                            <flux:select.option :value="$option">{{ $option }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>

                <div class="mt-4">
                    <flux:textarea wire:model="remarks" :label="__('Details / remarks')" rows="3" placeholder="{{ __('What work was done, issues, materials used, or notes for admin...') }}" />
                </div>
            </x-panel>

            <x-panel title="{{ __('Manpower') }}" flush>
                <x-slot:actions>
                    <flux:button size="sm" icon="plus" wire:click="addManpower">{{ __('Add trade') }}</flux:button>
                </x-slot:actions>

                <div class="p-5">
                    <x-field-error :message="$errors->first('manpower')" class="mb-3" />

                    <div class="overflow-x-auto">
                        <flux:table>
                            <flux:table.columns>
                                <flux:table.column>{{ __('Trade') }}</flux:table.column>
                                <flux:table.column class="w-28">{{ __('Count') }}</flux:table.column>
                                <flux:table.column class="w-28">{{ __('Hours') }}</flux:table.column>
                                <flux:table.column class="w-10"></flux:table.column>
                            </flux:table.columns>

                            <flux:table.rows>
                                @foreach ($manpower as $i => $row)
                                    <flux:table.row :key="'mp-'.$i">
                                        <flux:table.cell>
                                            <flux:select wire:model="manpower.{{ $i }}.trade" size="sm">
                                                @foreach ($trades as $trade)
                                                    <flux:select.option :value="$trade">{{ $trade }}</flux:select.option>
                                                @endforeach
                                            </flux:select>
                                            <x-field-error :message="$errors->first('manpower.'.$i.'.trade')" class="mt-1" />
                                        </flux:table.cell>
                                        <flux:table.cell>
                                            <flux:input wire:model="manpower.{{ $i }}.count" type="number" min="0" size="sm" />
                                            <x-field-error :message="$errors->first('manpower.'.$i.'.count')" class="mt-1" />
                                        </flux:table.cell>
                                        <flux:table.cell>
                                            <flux:input wire:model="manpower.{{ $i }}.hours" type="number" step="0.5" min="0" max="24" size="sm" />
                                            <x-field-error :message="$errors->first('manpower.'.$i.'.hours')" class="mt-1" />
                                        </flux:table.cell>
                                        <flux:table.cell>
                                            <flux:button size="xs" variant="ghost" icon="trash" aria-label="{{ __('Remove trade') }}" wire:click="removeManpower({{ $i }})" />
                                        </flux:table.cell>
                                    </flux:table.row>
                                @endforeach
                            </flux:table.rows>
                        </flux:table>
                    </div>

                    <flux:text class="mt-3 text-xs text-zinc-500 dark:text-zinc-400">
                        {{ __('Manpower total: :total', ['total' => collect($manpower)->sum(fn ($row) => (int) ($row['count'] ?? 0))]) }}
                    </flux:text>
                </div>
            </x-panel>

            <x-panel title="{{ __('Photos / files') }}">
                <div
                    x-data="{
                        uploading: false,
                        error: '',
                        async uploadFiles(event) {
                            const files = Array.from(event.target.files || []);
                            if (!files.length) return;
                            this.uploading = true;
                            this.error = '';
                            const current = $wire.photos || [];
                            for (const file of files) {
                                const form = new FormData();
                                form.append('file', file);
                                try {
                                    const response = await fetch(@js(route('portal.dsr.upload')), {
                                        method: 'POST',
                                        headers: {
                                            'X-CSRF-TOKEN': @js(csrf_token()),
                                            'Accept': 'application/json',
                                        },
                                        body: form,
                                    });
                                    const data = await response.json();
                                    if (!response.ok) {
                                        this.error = data.message || @js(__('Could not upload file.'));
                                        continue;
                                    }
                                    current.push(data);
                                } catch (e) {
                                    this.error = @js(__('Could not upload file.'));
                                }
                            }
                            $wire.set('photos', current);
                            this.uploading = false;
                            event.target.value = '';
                        }
                    }"
                    class="space-y-3"
                >
                    <input
                        type="file"
                        multiple
                        accept="image/*,.pdf,.doc,.docx,.xls,.xlsx"
                        x-on:change="uploadFiles($event)"
                        class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm file:me-3 file:rounded-md file:border-0 file:bg-zinc-100 file:px-3 file:py-1 file:text-sm dark:file:bg-zinc-700"
                    >

                    <div x-show="uploading" x-cloak class="text-sm text-zinc-500 dark:text-zinc-400">
                        {{ __('Uploading files...') }}
                    </div>
                    <div x-show="error" x-cloak class="text-sm text-red-600 dark:text-red-400" x-text="error"></div>

                    @if (count($photos) > 0)
                        <div class="space-y-2">
                            @foreach ($photos as $i => $photo)
                                <div class="flex items-center justify-between gap-3 rounded-lg bg-surface-subtle px-3 py-2 text-sm">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <flux:icon.document class="size-4 shrink-0 text-zinc-400" />
                                        <span class="truncate">{{ $photo['name'] }}</span>
                                        <span class="shrink-0 text-zinc-500">{{ \App\Support\DecimalFormat::format(((int) ($photo['size'] ?? 0)) / 1024, 0) }} KB</span>
                                    </div>
                                    <flux:button size="xs" variant="ghost" wire:click="removePhoto({{ $i }})">
                                        {{ __('Remove') }}
                                    </flux:button>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <x-field-error :message="$errors->first('photos')" />
                    <x-field-error :message="$errors->first('photos.*.name')" />
                    <x-field-error :message="$errors->first('photos.*.path')" />
                </div>
            </x-panel>

            <x-form-actions>
                <flux:button variant="ghost" :href="route('portal.dsr.index')" wire:navigate>
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button type="submit" variant="primary" icon="check">
                    {{ __('Submit report') }}
                </flux:button>
            </x-form-actions>
        </form>
    @endif
</div>

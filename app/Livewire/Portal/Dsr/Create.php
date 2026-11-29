<?php

namespace App\Livewire\Portal\Dsr;

use App\Enums\DsrStatus;
use App\Models\Contractor;
use App\Models\DsrManpower;
use App\Models\ProjectJob;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app.contractor')]
#[Title('New Site Report')]
class Create extends Component
{
    /**
     * @var list<string>
     */
    public const WEATHER = ['Clear', 'Cloudy', 'Rain', 'Windy', 'Fog'];

    public string $projectJobId = '';

    public string $reportDate = '';

    public string $weather = 'Clear';

    public string $remarks = '';

    /** @var array<int, array{trade: string, count: int|string, hours: int|string}> */
    public array $manpower = [];

    /** @var array<int, array{name: string, size: int, mime: string, path: string}> */
    public array $photos = [];

    public function mount(): void
    {
        $this->reportDate = today()->toDateString();
        $this->manpower = [$this->blankManpower()];
    }

    public function addManpower(): void
    {
        $this->manpower[] = $this->blankManpower();
    }

    public function removeManpower(int $index): void
    {
        unset($this->manpower[$index]);
        $this->manpower = array_values($this->manpower);
    }

    public function removePhoto(int $index): void
    {
        unset($this->photos[$index]);
        $this->photos = array_values($this->photos);
    }

    public function save(): void
    {
        $contractor = $this->contractor();
        abort_unless($contractor !== null, 403);

        $this->manpower = array_values(array_filter(
            $this->manpower,
            fn (array $row): bool => (int) $row['count'] > 0
        ));

        $this->photos = array_slice($this->photos, 0, 8);

        $assignedJobIds = $this->assignedJobs($contractor)->pluck('id')->all();

        $validated = $this->validate([
            'projectJobId' => ['required', 'integer', Rule::in($assignedJobIds)],
            'reportDate' => ['required', 'date', 'before_or_equal:today'],
            'weather' => ['required', Rule::in(self::WEATHER)],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'manpower' => ['array'],
            'manpower.*.trade' => ['required', Rule::in(DsrManpower::TRADES)],
            'manpower.*.count' => ['required', 'integer', 'min:1', 'max:1000'],
            'manpower.*.hours' => ['required', 'numeric', 'min:0', 'max:24'],
            'photos' => ['array', 'max:8'],
            'photos.*.name' => ['required', 'string', 'max:255'],
            'photos.*.size' => ['required', 'integer', 'min:0'],
            'photos.*.mime' => ['required', 'string', 'max:100'],
            'photos.*.path' => ['required', 'string', 'max:1024'],
        ], [
            'projectJobId.required' => __('Select the task this report is for.'),
            'projectJobId.in' => __('Selected task is not assigned to you.'),
        ]);

        foreach ($this->photos as $index => $photo) {
            $path = $photo['path'];
            $expectedPrefix = 'dsr-photos/'.$contractor->company_id.'/';

            if (! str_starts_with($path, $expectedPrefix) || str_contains($path, '..') || ! Storage::disk('local')->exists($path)) {
                $this->addError("photos.{$index}.path", __('Uploaded file is invalid. Please upload again.'));

                return;
            }
        }

        $job = ProjectJob::query()->whereKey($validated['projectJobId'])->firstOrFail();

        $exists = $job->project->dailySiteReports()
            ->whereDate('report_date', $validated['reportDate'])
            ->exists();

        if ($exists) {
            $this->addError('reportDate', __('A site report already exists for this project on this date.'));

            return;
        }

        DB::transaction(function () use ($contractor, $job, $validated): void {
            $report = $job->project->dailySiteReports()->create([
                'project_job_id' => $job->id,
                'report_date' => $validated['reportDate'],
                'submitted_by_employee_id' => null,
                'submitted_by_contractor_id' => $contractor->id,
                'weather' => $validated['weather'],
                'manpower_total' => collect($this->manpower)->sum(fn ($row) => (int) $row['count']),
                'remarks' => $validated['remarks'] ?: null,
                'status' => DsrStatus::Submitted,
            ]);

            foreach ($this->manpower as $row) {
                $report->manpower()->create([
                    'trade' => $row['trade'],
                    'count' => (int) $row['count'],
                    'hours' => (float) $row['hours'],
                ]);
            }

            foreach ($this->photos as $photo) {
                $record = $report->photos()->create([
                    'filename' => $photo['name'],
                    'size_bytes' => (int) $photo['size'],
                    'mime' => $photo['mime'],
                    'path_mock' => '',
                    'path' => $photo['path'],
                ]);

                $record->update([
                    'path_mock' => '/mock/'.sprintf('0000000%d-0000-4000-8000-%012d', $record->id % 10, $record->id),
                ]);
            }
        });

        session()->flash('success', __('Site report submitted for admin review.'));

        $this->redirect(route('portal.dsr.index'), navigate: true);
    }

    public function render(): View
    {
        $contractor = $this->contractor();

        return view('livewire.portal.dsr.create', [
            'contractor' => $contractor,
            'jobs' => $contractor ? $this->assignedJobs($contractor)->get() : collect(),
            'trades' => DsrManpower::TRADES,
            'weatherOptions' => self::WEATHER,
        ]);
    }

    /**
     * @return Builder<ProjectJob>
     */
    private function assignedJobs(Contractor $contractor): Builder
    {
        return ProjectJob::query()
            ->where('contractor_id', $contractor->id)
            ->whereNotNull('project_id')
            ->with('project:id,name,code')
            ->orderByDesc('id');
    }

    private function contractor(): ?Contractor
    {
        $user = auth()->user();

        if (! $user || ! $user->isContractor()) {
            return null;
        }

        return Contractor::query()->where('user_id', $user->id)->first();
    }

    /**
     * @return array{trade: string, count: int, hours: int}
     */
    private function blankManpower(): array
    {
        return ['trade' => DsrManpower::TRADES[0], 'count' => 0, 'hours' => 8];
    }
}

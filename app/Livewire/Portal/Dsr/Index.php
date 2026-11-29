<?php

namespace App\Livewire\Portal\Dsr;

use App\Models\Contractor;
use App\Models\DailySiteReport;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app.contractor')]
#[Title('My Site Reports')]
class Index extends Component
{
    use WithPagination;

    public function render(): View
    {
        $contractor = $this->contractor();

        $reports = $contractor
            ? DailySiteReport::query()
                ->where('submitted_by_contractor_id', $contractor->id)
                ->with(['project', 'projectJob', 'photos'])
                ->orderByDesc('report_date')
                ->orderByDesc('id')
                ->paginate(20)
            : DailySiteReport::query()->whereRaw('1 = 0')->paginate(20);

        return view('livewire.portal.dsr.index', [
            'contractor' => $contractor,
            'reports' => $reports,
        ]);
    }

    private function contractor(): ?Contractor
    {
        $user = auth()->user();

        if (! $user || ! $user->isContractor()) {
            return null;
        }

        return Contractor::query()->where('user_id', $user->id)->first();
    }
}

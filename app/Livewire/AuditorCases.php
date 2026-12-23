<?php

namespace App\Livewire;

use App\Enums\CaseStatus;
use App\Models\WorkerCase;
use App\Services\CaseStationTimeline;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithPagination;

class AuditorCases extends Component
{
    use WithPagination;

    private const CASES_PER_PAGE = 25;

    public ?string $status = null;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();

        if ($this->status !== null && $this->status !== '' && CaseStatus::tryFrom($this->status) === null) {
            $this->status = null;
            $this->addError('status', 'قيمة الحالة غير صالحة');
        }
    }

    public function render()
    {
        $cases = $this->filteredCases();

        return view('livewire.auditor-cases', [
            'cases' => $cases,
            'statuses' => CaseStatus::cases(),
            'pdfCaseIds' => $this->caseIdsWithPdf($cases),
            'timelines' => $this->caseTimelines($cases),
        ]);
    }

    /**
     * @param  LengthAwarePaginator<WorkerCase>  $cases
     * @return array<int, int>
     */
    private function caseIdsWithPdf(LengthAwarePaginator $cases): array
    {
        $ids = [];
        $disk = Storage::disk('local');

        foreach ($cases as $caseItem) {
            $files = collect($disk->files("cases/{$caseItem->id}/pdf"));

            if ($files->contains(fn ($path) => str_ends_with($path, '.pdf'))) {
                $ids[] = $caseItem->id;
            }
        }

        return $ids;
    }

    /**
     * @param  LengthAwarePaginator<WorkerCase>  $cases
     * @return array<int, array{start: CarbonInterface, stations: list<array<string, mixed>>}>
     */
    private function caseTimelines(LengthAwarePaginator $cases): array
    {
        $timelines = [];
        $timeline = app(CaseStationTimeline::class);

        foreach ($cases as $caseItem) {
            $timelines[$caseItem->id] = $timeline->timeline($caseItem);
        }

        return $timelines;
    }

    private function filteredCases(): LengthAwarePaginator
    {
        return WorkerCase::query()
            ->with(['latestReturn', 'documents.creator', 'evaluation'])
            ->when(
                $this->status !== null && $this->status !== '',
                fn (Builder $query) => $query->where('status', $this->status),
            )
            ->when(
                $this->search !== '',
                fn (Builder $query) => $query->where(function (Builder $query) {
                    $term = '%'.$this->search.'%';
                    $query->where('full_name', 'like', $term)
                        ->orWhere('occupation', 'like', $term)
                        ->orWhere('passport_number', 'like', $term)
                        ->orWhere('ticket_number', 'like', $term);
                }),
            )
            ->orderByDesc('updated_at')
            ->paginate(self::CASES_PER_PAGE);
    }
}

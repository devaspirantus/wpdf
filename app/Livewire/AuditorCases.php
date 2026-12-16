<?php

namespace App\Livewire;

use App\Enums\CaseStatus;
use App\Models\WorkerCase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class AuditorCases extends Component
{
    use WithPagination;

    private const CASES_PER_PAGE = 25;

    #[Locked]
    public ?string $status = null;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $cases = $this->filteredCases();

        return view('livewire.auditor-cases', [
            'cases' => $cases,
            'statuses' => CaseStatus::cases(),
            'pdfCaseIds' => $this->caseIdsWithPdf($cases),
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

    private function filteredCases(): LengthAwarePaginator
    {
        return WorkerCase::query()
            ->with('latestReturn')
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

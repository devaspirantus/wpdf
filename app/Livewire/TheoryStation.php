<?php

namespace App\Livewire;

use App\Enums\CaseStatus;
use App\Enums\Role;
use App\Enums\Station;
use App\Exceptions\IncompleteStationException;
use App\Models\WorkerCase;
use App\Queries\PendingTheoryCases;
use App\Services\CaseBranchAccess;
use App\Services\CaseStateMachine;
use App\Services\CaseStationAccess;
use App\Services\StationCompletion;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use LogicException;

class TheoryStation extends Component
{
    use WithPagination;

    public ?WorkerCase $case = null;

    public bool $advancedTo = false;

    public ?string $advanceError = null;

    /** @var list<string> */
    public array $missingRequirements = [];

    /**
     * @var list<array{label: string, met: bool}>
     */
    public array $requirements = [];

    public bool $hasMissing = true;

    public bool $isReturned = false;

    public ?string $returnNote = null;

    /** @var list<string> */
    public array $retakingPhotoTypes = [];

    public string $search = '';

    public function mount(): void
    {
        $caseId = request()->query('case');

        if ($caseId !== null && $caseId !== '') {
            $this->selectCase((int) $caseId);

            return;
        }

        if ($this->case === null) {
            return;
        }

        // The case arrived via the /theory/{case} route param, which Livewire
        // binds unscoped. Re-resolve it within the requester's branch scope and
        // enforce station access, exactly like the query-param path.
        $boundId = $this->case->getKey();
        $this->case = null;

        $case = CaseBranchAccess::scope(WorkerCase::query())->find($boundId);

        if ($case === null || ! $case->has_theory) {
            abort(404, 'الحالة غير موجودة');
        }

        if (! CaseStationAccess::canOpen(Auth::user(), $case, Station::theory)) {
            abort(403, 'غير مصرح لك بالدخول لهذه المحطة');
        }

        $this->case = $case;
        $this->resetStationState();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function selectCase(int $id): void
    {
        $case = CaseBranchAccess::scope(WorkerCase::query())->find($id);

        if ($case === null || ! $case->has_theory) {
            return;
        }

        if (! CaseStationAccess::canOpen(Auth::user(), $case, Station::theory)) {
            abort(403, 'غير مصرح لك بالدخول لهذه المحطة');
        }

        $this->case = $case;
        $this->resetStationState();
    }

    public function backToList(): void
    {
        $this->case = null;
        $this->resetStationState();
        $this->hasMissing = true;
    }

    public function advance(CaseStateMachine $stateMachine): void
    {
        if ($this->case === null) {
            return;
        }

        $this->assertCanMutate();

        $this->reset(['advanceError', 'missingRequirements', 'advancedTo']);

        try {
            $this->case = $stateMachine->advance($this->case);
        } catch (IncompleteStationException $e) {
            $this->advanceError = $e->getMessage();
            $this->missingRequirements = $e->missing;

            $this->refreshRequirements();

            return;
        } catch (LogicException $e) {
            $this->advanceError = $e->getMessage();
            $this->missingRequirements = [];

            return;
        }

        $this->advancedTo = true;
    }

    public function resubmit(CaseStateMachine $stateMachine): void
    {
        if ($this->case === null) {
            return;
        }

        $this->assertCanMutate();

        $this->reset(['advanceError', 'missingRequirements', 'advancedTo']);

        $missing = app(StationCompletion::class)->missing($this->case->fresh(), Station::theory);
        if ($missing !== []) {
            $this->advanceError = 'لا يمكن الإرجاع للمراجعة قبل اكتمال مستندات المختبر النظري';
            $this->missingRequirements = $missing;

            return;
        }

        $this->case = $stateMachine->resubmitToReview($this->case);
        $this->isReturned = false;
        $this->returnNote = null;
        $this->advancedTo = true;
    }

    #[On('case-document-stored')]
    public function documentStored(int $caseId): void
    {
        if ($this->case === null || (int) $this->case->id !== $caseId) {
            return;
        }

        $this->refreshRequirements();
    }

    #[On('case-photo-retaking')]
    public function photoRetaking(int $caseId, string $type, bool $isRetaking): void
    {
        if ($this->case === null || (int) $this->case->id !== $caseId) {
            return;
        }

        $position = array_search($type, $this->retakingPhotoTypes, true);

        if ($isRetaking && $position === false) {
            $this->retakingPhotoTypes[] = $type;
        }

        if (! $isRetaking && $position !== false) {
            unset($this->retakingPhotoTypes[$position]);
            $this->retakingPhotoTypes = array_values($this->retakingPhotoTypes);
        }

        $this->refreshRequirements();
    }

    public function render()
    {
        $this->refreshRequirements();

        $cases = $this->pendingCases();

        return view('livewire.theory-station', [
            'pendingCases' => $cases,
            'theoryPhoto' => $this->case?->documents()
                ->where('station', Station::theory)
                ->where('type', 'theory_photo')
                ->first(),
            'photoRetakingLabels' => StationCompletion::labelsForTypes($this->retakingPhotoTypes),
        ]);
    }

    private function assertCanMutate(): void
    {
        abort_if(Auth::user()?->role === Role::auditor, 403, 'غير مصرح لك بالدخول لهذه المحطة');

        if ($this->case === null) {
            return;
        }

        // Re-resolve within the requester's branch scope so a stale or cross-
        // branch case cannot be mutated through advance/resubmit.
        $case = CaseBranchAccess::scope(WorkerCase::query())->find($this->case->getKey());

        if ($case === null || ! CaseStationAccess::canOpen(Auth::user(), $case, Station::theory)) {
            abort(403, 'غير مصرح لك بالدخول لهذه الحالة');
        }

        $this->case = $case;
    }

    private function pendingCases()
    {
        return PendingTheoryCases::paginate($this->search);
    }

    private function refreshRequirements(): void
    {
        if ($this->case === null) {
            $this->requirements = [];
            $this->hasMissing = true;
            $this->isReturned = false;
            $this->returnNote = null;

            return;
        }

        $this->case = $this->case->fresh();

        $this->syncReturnedState();

        $stationCompletion = app(StationCompletion::class);
        $this->requirements = $stationCompletion->requirements($this->case, Station::theory);
        $this->hasMissing = $stationCompletion->missing($this->case, Station::theory) !== [];
    }

    private function resetStationState(): void
    {
        $this->advanceError = null;
        $this->advancedTo = false;
        $this->missingRequirements = [];
        $this->requirements = [];
        $this->hasMissing = true;
        $this->isReturned = false;
        $this->returnNote = null;
        $this->retakingPhotoTypes = [];
    }

    private function syncReturnedState(): void
    {
        $lastReturn = $this->case->returns()->latest('created_at')->first();

        $this->isReturned = $lastReturn !== null
            && $this->case->status === CaseStatus::returned
            && $lastReturn->returned_to_station === Station::theory;

        $this->returnNote = $this->isReturned ? $lastReturn->note : null;
    }
}

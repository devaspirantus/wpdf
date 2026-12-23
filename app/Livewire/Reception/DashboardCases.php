<?php

namespace App\Livewire\Reception;

use App\Actions\CreateWorkerCase;
use App\Actions\FindCaseByTicket;
use App\Actions\UpdateWorkerCase;
use App\Enums\CaseStatus;
use App\Enums\Role;
use App\Enums\Station;
use App\Exceptions\IncompleteStationException;
use App\Models\Branch;
use App\Models\LabType;
use App\Models\Profession;
use App\Models\Project;
use App\Models\WorkerCase;
use App\Queries\PendingReceptionCases;
use App\Services\CaseBranchAccess;
use App\Services\CaseStateMachine;
use App\Services\StationCompletion;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use LogicException;

class DashboardCases extends Component
{
    use WithPagination;

    private const CASES_PER_PAGE = 25;

    public string $fullName = '';

    public ?int $branchId = null;

    public string $occupation = '';

    public string $passportNumber = '';

    public string $ticketNumber = '';

    public ?string $countryIdNumber = null;

    public ?string $previousResidencyNumber = null;

    public ?string $hasParticipation = null;

    public ?int $labTypeId = null;

    public ?int $projectId = null;

    public string $search = '';

    public string $returnedSearch = '';

    public ?int $editingId = null;

    public bool $canChangeOccupation = true;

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

    public function boot(): void
    {
        abort_unless(
            in_array(auth()->user()?->role, [Role::reception, Role::admin, Role::auditor], true),
            403,
            'غير مصرح لك بالدخول لهذه المحطة',
        );
    }

    private function assertCanMutate(): void
    {
        abort_if(auth()->user()?->role === Role::auditor, 403, 'غير مصرح لك بالدخول لهذه المحطة');
    }

    public function mount(): void
    {
        $caseId = request()->query('case');

        if ($caseId !== null && $caseId !== '') {
            $this->selectCase((int) $caseId);
        }
    }

    public function selectCase(int $id): void
    {
        $case = CaseBranchAccess::scope(WorkerCase::query())->find($id);

        if (
            $case === null
            || ($case->status !== CaseStatus::reception && $case->returnedToStation() !== Station::reception)
        ) {
            return;
        }

        $this->case = $case;
        $this->resetStationState();
        $this->refreshRequirements();
    }

    public function backToList(): void
    {
        $this->case = null;
        $this->resetStationState();
        $this->hasMissing = true;
    }

    public function create(CreateWorkerCase $createWorkerCase): void
    {
        $this->assertCanMutate();

        abort_if($this->editingId !== null, 409, 'ألغِ التعديل قبل إنشاء ملف جديد');

        $this->reset(['case', 'advancedTo', 'advanceError', 'missingRequirements', 'requirements', 'isReturned', 'returnNote']);

        $this->validate(
            rules: [
                'fullName' => 'required|string|max:255',
                'branchId' => $this->userBranchId() === null
                    ? ['required', 'integer', Rule::exists('branches', 'id')]
                    : ['nullable', 'integer', Rule::exists('branches', 'id')],
                'occupation' => ['required', 'string', Rule::exists('professions', 'name')],
                'passportNumber' => 'required|string|max:255',
                'ticketNumber' => 'required|string|max:255',
                'countryIdNumber' => ['nullable', 'numeric'],
                'previousResidencyNumber' => ['nullable', 'numeric'],
                'hasParticipation' => ['nullable', 'boolean'],
                'labTypeId' => ['nullable', 'integer', Rule::exists('lab_types', 'id')],
                'projectId' => ['nullable', 'integer', Rule::exists('projects', 'id')],
            ],
            messages: [
                'required' => 'هذا الحقل مطلوب',
                'max' => 'هذا الحقل يتجاوز الحد المسموح',
                'numeric' => 'هذا الحقل يجب أن يكون رقما',
                'in' => 'المهنة المحددة غير صحيحة',
                'exists' => 'المهنة المحددة غير صحيحة',
                'labTypeId.exists' => 'نوع المختبر المحدد غير صحيح',
                'projectId.exists' => 'المشروع المحدد غير صحيح',
            ],
            attributes: [
                'fullName' => 'اسم العامل',
                'branchId' => 'الفرع',
                'occupation' => 'المهنة',
                'passportNumber' => 'رقم الجواز',
                'ticketNumber' => 'رقم التذكرة',
                'countryIdNumber' => 'رقم الهوية في بلد الإقامة',
                'previousResidencyNumber' => 'رقم الإقامة السابقة',
                'hasParticipation' => 'سبق المشاركة',
                'labTypeId' => 'نوع المختبر',
                'projectId' => 'اسم المشروع',
            ]
        );

        $this->case = $createWorkerCase->handle(
            $this->fullName,
            $this->selectedBranchId(),
            $this->occupation,
            $this->passportNumber,
            $this->ticketNumber,
            countryIdNumber: $this->toNumberOrNull($this->countryIdNumber),
            previousResidencyNumber: $this->toNumberOrNull($this->previousResidencyNumber),
            hasParticipation: $this->hasParticipationValue(),
            labTypeId: $this->toIntOrNull($this->labTypeId),
            projectId: $this->toIntOrNull($this->projectId),
        );

        $this->dispatch('toast', message: 'تم إنشاء حالة العامل بنجاح', type: 'success');
        $this->resetForm();
        $this->refreshRequirements();
    }

    public function fillTicketNumber(string $ticketNumber): void
    {
        $this->assertCanMutate();

        $ticketNumber = trim($ticketNumber);

        $case = app(FindCaseByTicket::class)->handle($ticketNumber);

        if ($case === null) {
            $this->dispatch(
                'toast',
                message: "لم يتم العثور على حالة برقم التذكرة: {$ticketNumber}",
                type: 'error',
            );

            return;
        }

        $this->editingId = null;
        $this->fullName = $case->full_name;
        $this->branchId = $case->branch_id ?? null;
        $this->occupation = $case->occupation;
        $this->canChangeOccupation = true;
        $this->passportNumber = $case->passport_number;
        $this->ticketNumber = $case->ticket_number;
        $this->countryIdNumber = $case->country_id_number !== null ? (string) $case->country_id_number : null;
        $this->previousResidencyNumber = $case->previous_residency_number !== null ? (string) $case->previous_residency_number : null;
        $this->hasParticipation = $case->has_participation === null ? null : ($case->has_participation ? '1' : '0');
        $this->labTypeId = $case->lab_type_id;
        $this->projectId = $case->project_id;
        $this->resetValidation();
        $this->dispatch(
            'toast',
            message: 'تم تعبئة بيانات العامل من رمز التذكرة. راجع الحقول ثم أنشئ الملف.',
            type: 'success',
        );
    }

    public function edit(int $id, UpdateWorkerCase $updateWorkerCase): void
    {
        $this->assertCanMutate();

        $case = CaseBranchAccess::scope(WorkerCase::query())->find($id);

        if ($case === null) {
            abort(404, 'الحالة غير موجودة');
        }

        $this->editingId = $case->id;
        $this->fullName = $case->full_name;
        $this->branchId = $case->branch_id;
        $this->occupation = $case->occupation;
        $this->canChangeOccupation = $updateWorkerCase->canChangeOccupation($case);
        $this->passportNumber = $case->passport_number;
        $this->ticketNumber = $case->ticket_number;
        $this->countryIdNumber = $case->country_id_number !== null ? (string) $case->country_id_number : null;
        $this->previousResidencyNumber = $case->previous_residency_number !== null ? (string) $case->previous_residency_number : null;
        $this->hasParticipation = $case->has_participation === null ? null : ($case->has_participation ? '1' : '0');
        $this->labTypeId = $case->lab_type_id;
        $this->projectId = $case->project_id;
    }

    public function updatedBranchId(): void
    {
        if ($this->branchId === null) {
            return;
        }

        if ($this->editingId === null || $this->canChangeOccupation) {
            $this->reset('occupation');
            $this->resetValidation('occupation');
        }
    }

    public function updatedHasParticipation(): void
    {
        if ($this->hasParticipation !== '1') {
            $this->reset('previousResidencyNumber');
            $this->resetValidation('previousResidencyNumber');
        }
    }

    public function cancelEdit(): void
    {
        $this->resetForm();
        $this->resetValidation();
    }

    public function update(UpdateWorkerCase $updateWorkerCase): void
    {
        $this->assertCanMutate();

        $case = CaseBranchAccess::scope(WorkerCase::query())->find($this->editingId);

        if ($case === null) {
            abort(404, 'الحالة غير موجودة');
        }

        $updateWorkerCase->handle(
            $case,
            $this->fullName,
            $this->occupation,
            $this->passportNumber,
            $this->ticketNumber,
            branchId: $this->userBranchId() === null ? $this->branchId : $case->branch_id,
            countryIdNumber: $this->toNumberOrNull($this->countryIdNumber),
            previousResidencyNumber: $this->toNumberOrNull($this->previousResidencyNumber),
            hasParticipation: $this->hasParticipationValue(),
            labTypeId: $this->toIntOrNull($this->labTypeId),
            projectId: $this->toIntOrNull($this->projectId),
        );

        $this->dispatch('toast', message: 'تم تحديث حالة العامل بنجاح', type: 'success');
        $this->resetForm();

        if ($this->case !== null && $this->case->id === $case->id) {
            $this->case = $case->fresh();
            $this->refreshRequirements();
        }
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

            return;
        } catch (LogicException $e) {
            $this->advanceError = $e->getMessage();
            $this->missingRequirements = [];

            return;
        }

        $this->refreshRequirements();
        $this->advancedTo = true;
    }

    public function resubmit(CaseStateMachine $stateMachine): void
    {
        if ($this->case === null) {
            return;
        }

        $this->assertCanMutate();

        $this->reset(['advanceError', 'missingRequirements', 'advancedTo']);

        $missing = app(StationCompletion::class)->missing($this->case->fresh(), Station::reception);
        if ($missing !== []) {
            $this->advanceError = 'لا يمكن الإرجاع للمراجعة قبل اكتمال مستندات الاستقبال';
            $this->missingRequirements = $missing;

            return;
        }

        $this->case = $stateMachine->resubmitToReview($this->case);
        $this->isReturned = false;
        $this->returnNote = null;
        $this->advancedTo = true;
    }

    #[On('case-document-stored')]
    public function documentStored(StationCompletion $stationCompletion, int $caseId): void
    {
        if ($this->case === null || (int) $this->case->id !== $caseId) {
            return;
        }

        $this->refreshRequirements($stationCompletion);
    }

    #[On('case-photo-retaking')]
    public function photoRetaking(StationCompletion $stationCompletion, int $caseId, string $type, bool $isRetaking): void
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

        $this->refreshRequirements($stationCompletion);
    }

    protected function filteredCases(): LengthAwarePaginator
    {
        return CaseBranchAccess::scope(WorkerCase::query())
            ->where('status', CaseStatus::reception)
            ->with('latestReturn')
            ->when(
                $this->search !== '',
                fn ($query) => $query->where(function ($query) {
                    $term = '%'.$this->search.'%';
                    $query->where('full_name', 'like', $term)
                        ->orWhere('occupation', 'like', $term)
                        ->orWhere('passport_number', 'like', $term)
                        ->orWhere('ticket_number', 'like', $term);
                }),
            )
            ->orderByDesc('created_at')
            ->paginate(self::CASES_PER_PAGE, pageName: 'casesPage');
    }

    public function updatedSearch(): void
    {
        $this->resetPage('casesPage');
    }

    public function updatedReturnedSearch(): void
    {
        $this->resetPage('returnedCasesPage');
    }

    protected function resetForm(): void
    {
        $this->reset(
            'editingId',
            'fullName',
            'branchId',
            'occupation',
            'canChangeOccupation',
            'passportNumber',
            'ticketNumber',
            'countryIdNumber',
            'previousResidencyNumber',
            'hasParticipation',
            'labTypeId',
            'projectId',
        );
    }

    private function toNumberOrNull(?string $value): ?float
    {
        $value = trim($value ?? '');

        return $value === '' ? null : (float) $value;
    }

    private function toIntOrNull(mixed $value): ?int
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : (int) $value;
    }

    /**
     * The participation select carries the raw option value ('1'/'0') so the
     * wire round-trip mirrors the select exactly; convert to a real bool only
     * at the action boundary.
     */
    private function hasParticipationValue(): ?bool
    {
        return match ($this->hasParticipation) {
            '1' => true,
            '0' => false,
            default => null,
        };
    }

    private function userBranchId(): ?int
    {
        return auth()->user()?->branch_id;
    }

    private function selectedBranchId(): ?int
    {
        return $this->userBranchId() ?? $this->branchId;
    }

    private function refreshRequirements(?StationCompletion $stationCompletion = null): void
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

        $stationCompletion = $stationCompletion ?? app(StationCompletion::class);
        $this->requirements = $stationCompletion->requirements($this->case, Station::reception);
        $this->hasMissing = $stationCompletion->missing($this->case, Station::reception) !== [];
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
            && $lastReturn->returned_to_station === Station::reception;

        $this->returnNote = $this->isReturned ? $lastReturn->note : null;
    }

    public function render()
    {
        return view('livewire.reception.dashboard-cases', [
            'cases' => $this->filteredCases(),
            'returnedCases' => PendingReceptionCases::paginate($this->returnedSearch, self::CASES_PER_PAGE),
            'returnedCount' => PendingReceptionCases::count($this->returnedSearch),
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'labTypes' => LabType::query()->orderBy('name')->get(['id', 'name']),
            'projects' => Project::query()->orderBy('name')->get(['id', 'name']),
            'occupations' => $this->selectedBranchId() === null
                ? collect()
                : Profession::query()
                    ->whereHas('branches', fn ($query) => $query->where('branches.id', $this->selectedBranchId()))
                    ->orderBy('id')
                    ->pluck('name'),
            'stationLabels' => $this->stationLabels(),
            'receptionDocuments' => $this->case?->documents()
                ->where('station', Station::reception)
                ->get()
                ->keyBy('type'),
            'photoRetakingLabels' => StationCompletion::labelsForTypes($this->retakingPhotoTypes),
        ]);
    }

    private function stationLabels(): array
    {
        if ($this->selectedBranchId() === null || $this->occupation === '') {
            return [];
        }

        $profession = Profession::query()
            ->where('name', $this->occupation)
            ->whereHas('branches', fn ($query) => $query->where('branches.id', $this->selectedBranchId()))
            ->first();

        if ($profession === null) {
            return [];
        }

        $labels = [];
        if ($profession->requires_theory) {
            $labels[] = 'المختبر النظري';
        }
        if ($profession->requires_practical) {
            $labels[] = 'المختبر العملي';
        }

        return $labels;
    }
}

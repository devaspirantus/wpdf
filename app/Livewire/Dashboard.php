<?php

namespace App\Livewire;

use App\Actions\CreateWorkerCase;
use App\Actions\UpdateWorkerCase;
use App\Enums\CaseStatus;
use App\Enums\Role;
use App\Enums\Station;
use App\Models\EvaluationTemplate;
use App\Models\Profession;
use App\Models\WorkerCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    use WithPagination;

    public string $fullName = '';

    public string $occupation = '';

    public ?int $evaluationTemplateId = null;

    public string $passportNumber = '';

    public string $ticketNumber = '';

    public bool $hasTheory = true;

    public bool $hasPractical = true;

    public ?string $successMessage = null;

    #[Locked]
    public ?int $editingId = null;

    public function updatedOccupation(): void
    {
        $this->evaluationTemplateId = null;
        $this->resetValidation('evaluationTemplateId');
    }

    public function updatedHasPractical(): void
    {
        if (! $this->hasPractical) {
            $this->evaluationTemplateId = null;
            $this->resetValidation('evaluationTemplateId');
        }
    }

    public function create(CreateWorkerCase $createWorkerCase): void
    {
        abort_unless($this->canManageCases(), 403, 'غير مصرح لك بإنشاء ملفات العمال');
        abort_if($this->editingId !== null, 409, 'ألغِ التعديل قبل إنشاء ملف جديد');

        $this->validate(
            rules: [
                'fullName' => 'required|string|max:255',
                'occupation' => ['required', 'string', Rule::exists('professions', 'name')],
                'passportNumber' => 'required|string|max:255',
                'ticketNumber' => 'required|string|max:255',
                'hasTheory' => 'required|boolean',
                'hasPractical' => 'required|boolean',
            ],
            messages: [
                'required' => 'هذا الحقل مطلوب',
                'max' => 'هذا الحقل يتجاوز الحد المسموح',
                'in' => 'المهنة المحددة غير صحيحة',
                'exists' => 'المهنة المحددة غير صحيحة',
            ],
            attributes: [
                'fullName' => 'اسم العامل',
                'occupation' => 'المهنة',
                'passportNumber' => 'رقم الجواز',
                'ticketNumber' => 'رقم التذكرة',
            ],
        );

        $createWorkerCase->handle(
            $this->fullName,
            $this->occupation,
            $this->passportNumber,
            $this->ticketNumber,
            $this->hasTheory,
            $this->hasPractical,
            $this->evaluationTemplateId,
        );

        $this->reset(
            'fullName',
            'occupation',
            'evaluationTemplateId',
            'passportNumber',
            'ticketNumber',
            'hasTheory',
            'hasPractical',
        );

        $this->successMessage = 'تم إنشاء ملف العامل بنجاح';
        $this->resetPage();
    }

    public function editCase(int $id): void
    {
        $this->authorizeReception();

        $case = WorkerCase::query()->findOrFail($id);
        $this->resetValidation();
        $this->successMessage = null;
        $this->editingId = $case->id;
        $this->fullName = $case->full_name;
        $this->occupation = $case->occupation;
        $this->evaluationTemplateId = $case->evaluation_template_id;
        $this->passportNumber = $case->passport_number;
        $this->ticketNumber = $case->ticket_number;
        $this->hasTheory = $case->has_theory;
        $this->hasPractical = $case->has_practical;
    }

    public function updateCase(UpdateWorkerCase $updateWorkerCase): void
    {
        $this->authorizeReception();
        abort_if($this->editingId === null, 404);

        $case = WorkerCase::query()->findOrFail($this->editingId);
        $updateWorkerCase->handle(
            $case,
            $this->fullName,
            $this->occupation,
            $this->passportNumber,
            $this->ticketNumber,
            $this->evaluationTemplateId,
        );

        $this->resetCaseForm();
        $this->resetValidation();
        $this->successMessage = 'تم تحديث ملف العامل بنجاح';
    }

    public function cancelEdit(): void
    {
        $this->authorizeReception();
        $this->resetCaseForm();
        $this->resetValidation();
        $this->successMessage = null;
    }

    public function stationUrlFor(WorkerCase $case): ?string
    {
        return match (auth()->user()?->role) {
            Role::reception => $this->isAtStation($case, CaseStatus::reception, Station::reception)
                ? route('reception', ['case' => $case->id])
                : null,
            Role::theory => $this->isAtStation($case, CaseStatus::theory, Station::theory)
                ? route('theory')
                : null,
            Role::practical => $this->isAtStation($case, CaseStatus::practical, Station::practical)
                ? route('practical', ['case' => $case->id])
                : null,
            Role::review => $case->status === CaseStatus::review
                ? route('review')
                : null,
            Role::admin => $this->adminStationUrlFor($case),
            default => null,
        };
    }

    private function adminStationUrlFor(WorkerCase $case): ?string
    {
        $station = $case->status === CaseStatus::returned
            ? $case->returnedToStation()
            : Station::tryFrom($case->status->value);

        return match ($station) {
            Station::reception => route('reception', ['case' => $case->id]),
            Station::theory => route('theory'),
            Station::practical => $case->has_practical ? route('practical', ['case' => $case->id]) : null,
            Station::review => route('review'),
            default => null,
        };
    }

    public function isReturnedToCurrentStation(WorkerCase $case): bool
    {
        return $case->status === CaseStatus::returned
            && $case->returnedToStation()?->value === auth()->user()?->role?->value;
    }

    public function render()
    {
        $editingCase = $this->editingId === null
            ? null
            : WorkerCase::query()->findOrFail($this->editingId);

        return view('dashboard', [
            'cases' => WorkerCase::query()
                ->with('latestReturn.returnedBy')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(25),
            'evaluationTemplates' => EvaluationTemplate::query()
                ->whereIn('id', DB::table('evaluation_template_professions')
                    ->select('evaluation_template_id')
                    ->where('profession', $this->occupation))
                ->orderBy('name')
                ->get(),
            'professions' => Profession::query()->orderBy('id')->pluck('name')->all(),
            'canCreateCase' => $this->canManageCases(),
            'canChangeTemplate' => $editingCase === null || $editingCase->status === CaseStatus::reception,
            'isAdmin' => auth()->user()?->role === Role::admin,
        ]);
    }

    private function canManageCases(): bool
    {
        return in_array(auth()->user()?->role, [Role::reception, Role::admin], true);
    }

    private function authorizeReception(): void
    {
        abort_unless($this->canManageCases(), 403, 'غير مصرح لك بتعديل ملفات العمال');
    }

    private function resetCaseForm(): void
    {
        $this->reset(
            'editingId',
            'fullName',
            'occupation',
            'evaluationTemplateId',
            'passportNumber',
            'ticketNumber',
            'hasTheory',
            'hasPractical',
        );
    }

    private function isAtStation(WorkerCase $case, CaseStatus $status, Station $station): bool
    {
        return $case->status === $status || $case->returnedToStation() === $station;
    }
}

<?php

namespace App\Livewire;

use App\Actions\CreateWorkerCase;
use App\Enums\CaseStatus;
use App\Enums\Role;
use App\Enums\Station;
use App\Models\EvaluationTemplate;
use App\Models\WorkerCase;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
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
        abort_unless(
            auth()->user()?->role === Role::reception,
            403,
            'غير مصرح لك بإنشاء ملفات العمال',
        );

        $this->validate(
            rules: [
                'fullName' => 'required|string|max:255',
                'occupation' => ['required', 'string', 'in:'.implode(',', config('wpdf.professions'))],
                'passportNumber' => 'required|string|max:255',
                'ticketNumber' => 'required|string|max:255',
                'hasTheory' => 'required|boolean',
                'hasPractical' => 'required|boolean',
            ],
            messages: [
                'required' => 'هذا الحقل مطلوب',
                'max' => 'هذا الحقل يتجاوز الحد المسموح',
                'in' => 'المهنة المحددة غير صحيحة',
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
            'professions' => config('wpdf.professions'),
            'canCreateCase' => auth()->user()?->role === Role::reception,
            'isAdmin' => auth()->user()?->role === Role::admin,
        ]);
    }

    private function isAtStation(WorkerCase $case, CaseStatus $status, Station $station): bool
    {
        return $case->status === $status || $case->returnedToStation() === $station;
    }
}

<?php

namespace App\Livewire\Reception;

use App\Actions\CreateWorkerCase;
use App\Actions\UpdateWorkerCase;
use App\Enums\CaseStatus;
use App\Models\EvaluationTemplate;
use App\Models\WorkerCase;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class WorkerCases extends Component
{
    public ?array $cases = [];

    public ?int $editingId = null;

    public string $fullName = '';

    public string $occupation = '';

    public ?int $evaluationTemplateId = null;

    public bool $hasPractical = true;

    public bool $canChangeTemplate = true;

    public string $passportNumber = '';

    public string $ticketNumber = '';

    /**
     * @return array<int, string>
     */
    public static function occupations(): array
    {
        return config('wpdf.professions', []);
    }

    public function mount(): void
    {
        $this->loadCases();
    }

    public function create(CreateWorkerCase $createWorkerCase): void
    {
        $createWorkerCase->handle(
            $this->fullName,
            $this->occupation,
            $this->passportNumber,
            $this->ticketNumber,
            evaluationTemplateId: $this->evaluationTemplateId,
        );

        $this->dispatch('toast', message: 'تم إنشاء حالة العامل بنجاح', type: 'success');
        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $case = WorkerCase::query()->findOrFail($id);

        $this->editingId = $case->id;
        $this->fullName = $case->full_name;
        $this->occupation = $case->occupation;
        $this->evaluationTemplateId = $case->evaluation_template_id;
        $this->hasPractical = (bool) $case->has_practical;
        $this->canChangeTemplate = $case->status === CaseStatus::reception;
        $this->passportNumber = $case->passport_number;
        $this->ticketNumber = $case->ticket_number;
    }

    public function cancelEdit(): void
    {
        $this->resetForm();
    }

    public function update(UpdateWorkerCase $updateWorkerCase): void
    {
        $case = WorkerCase::query()->findOrFail($this->editingId);

        $updateWorkerCase->handle(
            $case,
            $this->fullName,
            $this->occupation,
            $this->passportNumber,
            $this->ticketNumber,
            $this->evaluationTemplateId,
        );

        $this->dispatch('toast', message: 'تم تحديث حالة العامل بنجاح', type: 'success');
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->reset(
            'editingId',
            'fullName',
            'occupation',
            'evaluationTemplateId',
            'hasPractical',
            'canChangeTemplate',
            'passportNumber',
            'ticketNumber',
        );
        $this->loadCases();
    }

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

    protected function loadCases(): void
    {
        $this->cases = WorkerCase::query()
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (WorkerCase $case): array => [
                'id' => $case->id,
                'full_name' => $case->full_name,
                'occupation' => $case->occupation,
                'passport_number' => $case->passport_number,
                'ticket_number' => $case->ticket_number,
                'status' => $case->status->arabicName(),
                'created_at' => $case->created_at?->format('d/m/Y'),
            ])
            ->values()
            ->all();
    }

    public function render()
    {
        return view('livewire.reception.worker-cases', [
            'evaluationTemplates' => EvaluationTemplate::query()
                ->whereIn('id', DB::table('evaluation_template_professions')
                    ->select('evaluation_template_id')
                    ->where('profession', $this->occupation))
                ->orderBy('name')
                ->get(),
        ]);
    }
}

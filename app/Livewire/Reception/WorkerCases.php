<?php

namespace App\Livewire\Reception;

use App\Actions\CreateWorkerCase;
use App\Actions\UpdateWorkerCase;
use App\Models\Branch;
use App\Models\Profession;
use App\Models\WorkerCase;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class WorkerCases extends Component
{
    public ?array $cases = [];

    public ?int $editingId = null;

    public string $fullName = '';

    public ?int $branchId = null;

    public string $occupation = '';

    public bool $hasPractical = true;

    public bool $canChangeOccupation = true;

    public string $passportNumber = '';

    public string $ticketNumber = '';

    public function mount(): void
    {
        $this->loadCases();
    }

    public function updatedBranchId(): void
    {
        $this->reset('occupation');
        $this->resetValidation('occupation');
    }

    public function create(CreateWorkerCase $createWorkerCase): void
    {
        $this->validate([
            'branchId' => ['required', 'integer', 'exists:branches,id'],
        ]);

        $createWorkerCase->handle(
            $this->fullName,
            $this->branchId,
            $this->occupation,
            $this->passportNumber,
            $this->ticketNumber,
            hasPractical: $this->hasPractical,
        );

        $this->dispatch('toast', message: 'تم إنشاء حالة العامل بنجاح', type: 'success');
        $this->resetForm();
    }

    public function edit(int $id, UpdateWorkerCase $updateWorkerCase): void
    {
        $case = WorkerCase::query()->findOrFail($id);

        $this->editingId = $case->id;
        $this->fullName = $case->full_name;
        $this->branchId = $case->branch_id ?? $this->occupationBranchId($case->occupation);
        $this->occupation = $case->occupation;
        $this->hasPractical = (bool) $case->has_practical;
        $this->canChangeOccupation = $updateWorkerCase->canChangeOccupation($case);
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

        $this->validate([
            'branchId' => ['required', 'integer', 'exists:branches,id'],
        ]);

        $updateWorkerCase->handle(
            $case,
            $this->fullName,
            $this->occupation,
            $this->passportNumber,
            $this->ticketNumber,
            branchId: $this->branchId,
        );

        $this->dispatch('toast', message: 'تم تحديث حالة العامل بنجاح', type: 'success');
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->reset(
            'editingId',
            'fullName',
            'branchId',
            'occupation',
            'hasPractical',
            'canChangeOccupation',
            'passportNumber',
            'ticketNumber',
        );
        $this->loadCases();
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

    private function occupationBranchId(string $occupation): ?int
    {
        return Profession::query()
            ->where('name', $occupation)
            ->with(['branches' => fn ($query) => $query->orderBy('branches.id')])
            ->first()?->branches->first()?->id;
    }

    public function render()
    {
        return view('livewire.reception.worker-cases', [
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'occupations' => Profession::query()
                ->whereHas('branches', fn ($query) => $query->where('branches.id', $this->branchId))
                ->orderBy('id')
                ->pluck('name'),
        ]);
    }
}

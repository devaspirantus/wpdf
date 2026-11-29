<?php

namespace App\Livewire\Reception;

use App\Actions\CreateWorkerCase;
use App\Actions\UpdateWorkerCase;
use App\Models\WorkerCase;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class WorkerCases extends Component
{
    public ?array $cases = [];

    public ?int $editingId = null;

    public string $fullName = '';

    public string $occupation = '';

    public string $passportNumber = '';

    public string $ticketNumber = '';

    public string $flash = '';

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
        $createWorkerCase->handle($this->fullName, $this->occupation, $this->passportNumber, $this->ticketNumber);

        $this->flash = 'تم إنشاء حالة العامل بنجاح';
        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $case = WorkerCase::query()->findOrFail($id);

        $this->editingId = $case->id;
        $this->fullName = $case->full_name;
        $this->occupation = $case->occupation;
        $this->passportNumber = $case->passport_number;
        $this->ticketNumber = $case->ticket_number;
        $this->flash = '';
    }

    public function cancelEdit(): void
    {
        $this->resetForm();
    }

    public function update(UpdateWorkerCase $updateWorkerCase): void
    {
        $case = WorkerCase::query()->findOrFail($this->editingId);

        $updateWorkerCase->handle($case, $this->fullName, $this->occupation, $this->passportNumber, $this->ticketNumber);

        $this->flash = 'تم تحديث حالة العامل بنجاح';
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->reset('editingId', 'fullName', 'occupation', 'passportNumber', 'ticketNumber');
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

    public function render()
    {
        return view('livewire.reception.worker-cases');
    }
}

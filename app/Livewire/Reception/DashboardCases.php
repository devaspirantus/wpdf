<?php

namespace App\Livewire\Reception;

use App\Actions\CreateWorkerCase;
use App\Models\WorkerCase;
use Illuminate\Support\Collection;
use Livewire\Component;

class DashboardCases extends Component
{
    public string $fullName = '';

    public string $occupation = '';

    public string $passportNumber = '';

    public string $ticketNumber = '';

    public bool $hasTheory = true;

    public bool $hasPractical = true;

    public string $search = '';

    /**
     * @return array<int, string>
     */
    public static function occupations(): array
    {
        return config('wpdf.professions', []);
    }

    public function create(CreateWorkerCase $createWorkerCase): void
    {
        $createWorkerCase->handle(
            $this->fullName,
            $this->occupation,
            $this->passportNumber,
            $this->ticketNumber,
            hasTheory: $this->hasTheory,
            hasPractical: $this->hasPractical,
        );

        $this->dispatch('toast', message: 'تم إنشاء حالة العامل بنجاح', type: 'success');
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->reset('fullName', 'occupation', 'hasTheory', 'hasPractical', 'passportNumber', 'ticketNumber');
    }

    /**
     * @return Collection<int, WorkerCase>
     */
    protected function filteredCases(): Collection
    {
        return WorkerCase::query()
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
            ->get();
    }

    public function render()
    {
        return view('livewire.reception.dashboard-cases', [
            'cases' => $this->filteredCases(),
        ]);
    }
}

<?php

namespace App\Livewire\Admin;

use App\Actions\DeleteCase;
use App\Enums\CaseStatus;
use App\Models\WorkerCase;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Cases extends Component
{
    use WithPagination;

    public ?string $search = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $id, DeleteCase $deleteCase): void
    {
        $deleteCase->handle($id);

        $this->dispatch('toast', message: 'تم حذف ملف العامل', type: 'success');
    }

    public function render()
    {
        $query = WorkerCase::query()
            ->with('branch')
            ->when(filled($this->search), function ($query): void {
                $term = (string) $this->search;
                $query->where(function ($q) use ($term): void {
                    $q->where('ticket_number', 'like', "%{$term}%")
                        ->orWhere('full_name', 'like', "%{$term}%")
                        ->orWhere('passport_number', 'like', "%{$term}%")
                        ->orWhere('occupation', 'like', "%{$term}%");
                });
            })
            ->orderByDesc('id');

        $cases = $query->paginate(15);

        return view('livewire.admin.cases', [
            'cases' => $cases,
            'statusArabic' => fn (CaseStatus $status): string => $status->arabicName(),
        ]);
    }
}

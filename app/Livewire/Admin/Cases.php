<?php

namespace App\Livewire\Admin;

use App\Actions\DeleteCase;
use App\Enums\CaseStatus;
use App\Models\WorkerCase;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Cases extends Component
{
    use WithPagination;

    public ?string $search = null;

    public ?int $deleteId = null;

    public ?string $deleteTicket = null;

    public ?string $deleteName = null;

    public string $ticketNumberConfirm = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function confirmDelete(int $id): void
    {
        $case = WorkerCase::query()->findOrFail($id);

        $this->deleteId = $id;
        $this->deleteTicket = $case->ticket_number;
        $this->deleteName = $case->full_name;
        $this->ticketNumberConfirm = '';
    }

    public function cancelDelete(): void
    {
        $this->resetDelete();
    }

    public function delete(DeleteCase $deleteCase): void
    {
        $this->validate([
            'ticketNumberConfirm' => ['required', 'string', 'max:255'],
        ], [
            'ticketNumberConfirm.required' => 'أدخل رقم التذكرة للمتابعة',
        ]);

        if ($this->ticketNumberConfirm !== $this->deleteTicket) {
            throw ValidationException::withMessages([
                'ticketNumberConfirm' => 'رقم التذكرة غير مطابق',
            ]);
        }

        $deleteCase->handle((int) $this->deleteId);

        $this->dispatch('toast', message: 'تم حذف ملف العامل', type: 'success');
        $this->resetDelete();
    }

    protected function resetDelete(): void
    {
        $this->reset('deleteId', 'deleteTicket', 'deleteName', 'ticketNumberConfirm');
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

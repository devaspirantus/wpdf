<?php

namespace App\Livewire\Admin;

use App\Actions\CreateProfession;
use App\Actions\DeleteProfession;
use App\Enums\Role;
use App\Models\Branch;
use App\Models\Profession;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Professions extends Component
{
    public string $name = '';

    public ?int $branchId = null;

    public bool $requiresTheory = true;

    public bool $requiresPractical = true;

    public ?int $editingId = null;

    public function boot(): void
    {
        abort_unless(auth()->user()?->role === Role::admin, 403, 'غير مصرح لك بالدخول لهذه المحطة');
    }

    public function create(CreateProfession $createProfession): void
    {
        $this->validate([
            'branchId' => ['required', 'integer', 'exists:branches,id'],
        ], [
            'branchId.required' => 'يرجى اختيار الفرع',
            'branchId.exists' => 'الفرع المحدد غير صحيح',
        ]);

        if (! $this->requiresTheory && ! $this->requiresPractical) {
            $this->addError('requiresTheory', 'يجب تعيين محطة واحدة على الأقل (نظري أو عملي) للمهنة');

            return;
        }
        $createProfession->handle($this->name, $this->branchId, $this->requiresTheory, $this->requiresPractical);
        $this->reset(['name', 'branchId', 'requiresTheory', 'requiresPractical']);
        $this->resetValidation();
        $this->dispatch('toast', message: 'تمت إضافة المهنة بنجاح', type: 'success');
    }

    public function editStations(int $id): void
    {
        $profession = Profession::query()->findOrFail($id);

        $this->editingId = $profession->id;
        $this->requiresTheory = $profession->requires_theory;
        $this->requiresPractical = $profession->requires_practical;
    }

    public function cancelEditStations(): void
    {
        $this->reset('editingId');
    }

    public function updateStations(): void
    {
        if (! $this->requiresTheory && ! $this->requiresPractical) {
            $this->addError('requiresTheory', 'يجب تعيين محطة واحدة على الأقل (نظري أو عملي) للمهنة');

            return;
        }

        $profession = Profession::query()->findOrFail($this->editingId);
        $profession->update([
            'requires_theory' => $this->requiresTheory,
            'requires_practical' => $this->requiresPractical,
        ]);

        $this->reset('editingId');
        $this->dispatch('toast', message: 'تم تحديث محطات المهنة', type: 'success');
    }

    public function delete(DeleteProfession $deleteProfession, int $id): void
    {
        $deleteProfession->handle($id);

        if ($this->editingId === $id) {
            $this->reset('editingId');
        }

        $this->dispatch('toast', message: 'تم حذف المهنة بنجاح', type: 'success');
    }

    public function render()
    {
        return view('livewire.admin.professions', [
            'professions' => Profession::query()->with('branch')->orderBy('name')->get(),
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}

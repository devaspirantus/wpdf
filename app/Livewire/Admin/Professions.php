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

    /** @var list<string>|string|null */
    public array|string|null $branchIds = [];

    public bool $requiresTheory = true;

    public bool $requiresPractical = true;

    public ?int $editingId = null;

    /** @var list<string>|string|null */
    public array|string|null $editingBranchIds = [];

    public function boot(): void
    {
        abort_unless(auth()->user()?->role === Role::admin, 403, 'غير مصرح لك بالدخول لهذه المحطة');
    }

    public function create(CreateProfession $createProfession): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'branchIds' => ['required', 'array', 'min:1'],
            'branchIds.*' => ['integer', 'exists:branches,id'],
        ], [
            'name.required' => 'هذا الحقل مطلوب',
            'name.max' => 'اسم المهنة يتجاوز الحد المسموح',
            'branchIds.required' => 'يرجى اختيار الفرع',
            'branchIds.min' => 'يرجى اختيار الفرع',
            'branchIds.*.exists' => 'الفرع المحدد غير صحيح',
        ]);

        if (! $this->requiresTheory && ! $this->requiresPractical) {
            $this->addError('requiresTheory', 'يجب تعيين محطة واحدة على الأقل (نظري أو عملي) للمهنة');

            return;
        }
        $createProfession->handle($this->name, (array) $this->branchIds, $this->requiresTheory, $this->requiresPractical);
        $this->reset(['name', 'branchIds', 'requiresTheory', 'requiresPractical']);
        $this->resetValidation();
        $this->dispatch('toast', message: 'تمت إضافة المهنة بنجاح', type: 'success');
    }

    public function edit(int $id): void
    {
        $profession = Profession::query()->findOrFail($id);

        $this->editingId = $profession->id;
        $this->requiresTheory = $profession->requires_theory;
        $this->requiresPractical = $profession->requires_practical;
        $this->editingBranchIds = $profession->branches()->pluck('branches.id')->map(fn ($id) => (string) $id)->all();
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId');
        $this->reset('editingBranchIds');
    }

    public function update(): void
    {
        if (! $this->requiresTheory && ! $this->requiresPractical) {
            $this->addError('requiresTheory', 'يجب تعيين محطة واحدة على الأقل (نظري أو عملي) للمهنة');

            return;
        }

        $this->validate([
            'editingBranchIds' => ['required', 'array', 'min:1'],
            'editingBranchIds.*' => ['integer', 'exists:branches,id'],
        ], [
            'editingBranchIds.required' => 'يرجى اختيار الفرع',
            'editingBranchIds.min' => 'يرجى اختيار الفرع',
            'editingBranchIds.*.exists' => 'الفرع المحدد غير صحيح',
        ]);

        $profession = Profession::query()->findOrFail($this->editingId);
        $profession->update([
            'requires_theory' => $this->requiresTheory,
            'requires_practical' => $this->requiresPractical,
        ]);
        $profession->branches()->sync(array_map('intval', (array) $this->editingBranchIds));

        $this->reset('editingId');
        $this->reset('editingBranchIds');
        $this->resetValidation();
        $this->dispatch('toast', message: 'تم تحديث المهنة بنجاح', type: 'success');
    }

    public function delete(DeleteProfession $deleteProfession, int $id): void
    {
        $deleteProfession->handle($id);

        if ($this->editingId === $id) {
            $this->cancelEdit();
        }

        $this->dispatch('toast', message: 'تم حذف المهنة بنجاح', type: 'success');
    }

    public function render()
    {
        return view('livewire.admin.professions', [
            'professions' => Profession::query()->with('branches')->orderBy('name')->get(),
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}

<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Models\Branch;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Branches extends Component
{
    public ?array $branches = [];

    public ?int $editingId = null;

    public string $name = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->role === Role::admin, 403, 'غير مصرح لك بالدخول لهذه المحطة');
        $this->loadBranches();
    }

    public function create(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255', 'unique:branches,name'],
        ], [
            'required' => 'اسم الفرع مطلوب',
            'unique' => 'الفرع موجود مسبقاَ',
        ]);

        Branch::query()->create(['name' => trim($this->name)]);

        $this->dispatch('toast', message: 'تم إنشاء الفرع بنجاح', type: 'success');
        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $branch = Branch::query()->findOrFail($id);

        $this->editingId = $branch->id;
        $this->name = $branch->name;
    }

    public function cancelEdit(): void
    {
        $this->resetForm();
    }

    public function update(): void
    {
        $branch = Branch::query()->findOrFail($this->editingId);

        $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('branches', 'name')->ignore($this->editingId)],
        ], [
            'required' => 'اسم الفرع مطلوب',
            'unique' => 'الفرع موجود مسبقاَ',
        ]);

        $branch->name = trim($this->name);
        $branch->save();

        $this->dispatch('toast', message: 'تم تحديث الفرع بنجاح', type: 'success');
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $branch = Branch::query()->findOrFail($id);

        $linked = $branch->professions()->count()
            + $branch->workerCases()->count()
            + $branch->users()->count();

        if ($linked > 0) {
            throw ValidationException::withMessages([
                'delete' => 'لا يمكن حذف الفرع لوجود مهن أو ملفات أو مستخدمين مرتبطة به.',
            ]);
        }

        $branch->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        $this->dispatch('toast', message: 'تم حذف الفرع بنجاح', type: 'success');
        $this->loadBranches();
    }

    protected function resetForm(): void
    {
        $this->reset('editingId', 'name');
        $this->loadBranches();
    }

    protected function loadBranches(): void
    {
        $this->branches = Branch::query()
            ->withCount(['professions', 'workerCases' => 'cases', 'users'])
            ->orderBy('name')
            ->get()
            ->map(fn (Branch $branch) => [
                'id' => $branch->id,
                'name' => $branch->name,
                'professions_count' => $branch->professions_count,
                'cases_count' => $branch->cases_count,
                'users_count' => $branch->users_count,
            ])
            ->values()
            ->all();
    }

    public function render()
    {
        return view('livewire.admin.branches');
    }
}

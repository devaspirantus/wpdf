<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Models\Project;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Projects extends Component
{
    public ?array $projects = [];

    public ?int $editingId = null;

    public string $name = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->role === Role::admin, 403, 'غير مصرح لك بالدخول لهذه المحطة');
        $this->loadProjects();
    }

    public function create(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255', 'unique:projects,name'],
        ], [
            'required' => 'اسم المشروع مطلوب',
            'unique' => 'المشروع موجود مسبقاَ',
        ]);

        Project::query()->create(['name' => trim($this->name)]);

        $this->dispatch('toast', message: 'تم إنشاء المشروع بنجاح', type: 'success');
        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $project = Project::query()->findOrFail($id);

        $this->editingId = $project->id;
        $this->name = $project->name;
    }

    public function cancelEdit(): void
    {
        $this->resetForm();
    }

    public function update(): void
    {
        $project = Project::query()->findOrFail($this->editingId);

        $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('projects', 'name')->ignore($this->editingId)],
        ], [
            'required' => 'اسم المشروع مطلوب',
            'unique' => 'المشروع موجود مسبقاَ',
        ]);

        $project->name = trim($this->name);
        $project->save();

        $this->dispatch('toast', message: 'تم تحديث المشروع بنجاح', type: 'success');
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $project = Project::query()->findOrFail($id);

        if ($project->workerCases()->count() > 0) {
            throw ValidationException::withMessages([
                'delete' => 'لا يمكن حذف المشروع لوجود ملفات عمال مرتبطة به.',
            ]);
        }

        $project->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        $this->dispatch('toast', message: 'تم حذف المشروع بنجاح', type: 'success');
        $this->loadProjects();
    }

    protected function resetForm(): void
    {
        $this->reset('editingId', 'name');
        $this->loadProjects();
    }

    protected function loadProjects(): void
    {
        $this->projects = Project::query()
            ->withCount(['workerCases as cases'])
            ->orderBy('name')
            ->get()
            ->map(fn (Project $project) => [
                'id' => $project->id,
                'name' => $project->name,
                'cases_count' => $project->cases_count,
            ])
            ->values()
            ->all();
    }

    public function render()
    {
        return view('livewire.admin.projects');
    }
}

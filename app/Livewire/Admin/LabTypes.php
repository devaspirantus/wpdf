<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Models\LabType;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LabTypes extends Component
{
    public ?array $labTypes = [];

    public ?int $editingId = null;

    public string $name = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->role === Role::admin, 403, 'غير مصرح لك بالدخول لهذه المحطة');
        $this->loadLabTypes();
    }

    public function create(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255', 'unique:lab_types,name'],
        ], [
            'required' => 'اسم نوع المختبر مطلوب',
            'unique' => 'نوع المختبر موجود مسبقاَ',
        ]);

        LabType::query()->create(['name' => trim($this->name)]);

        $this->dispatch('toast', message: 'تم إنشاء نوع المختبر بنجاح', type: 'success');
        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $labType = LabType::query()->findOrFail($id);

        $this->editingId = $labType->id;
        $this->name = $labType->name;
    }

    public function cancelEdit(): void
    {
        $this->resetForm();
    }

    public function update(): void
    {
        $labType = LabType::query()->findOrFail($this->editingId);

        $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('lab_types', 'name')->ignore($this->editingId)],
        ], [
            'required' => 'اسم نوع المختبر مطلوب',
            'unique' => 'نوع المختبر موجود مسبقاَ',
        ]);

        $labType->name = trim($this->name);
        $labType->save();

        $this->dispatch('toast', message: 'تم تحديث نوع المختبر بنجاح', type: 'success');
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $labType = LabType::query()->findOrFail($id);

        if ($labType->workerCases()->count() > 0) {
            throw ValidationException::withMessages([
                'delete' => 'لا يمكن حذف نوع المختبر لوجود ملفات عمال مرتبطة به.',
            ]);
        }

        $labType->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        $this->dispatch('toast', message: 'تم حذف نوع المختبر بنجاح', type: 'success');
        $this->loadLabTypes();
    }

    protected function resetForm(): void
    {
        $this->reset('editingId', 'name');
        $this->loadLabTypes();
    }

    protected function loadLabTypes(): void
    {
        $this->labTypes = LabType::query()
            ->withCount(['workerCases as cases'])
            ->orderBy('name')
            ->get()
            ->map(fn (LabType $labType) => [
                'id' => $labType->id,
                'name' => $labType->name,
                'cases_count' => $labType->cases_count,
            ])
            ->values()
            ->all();
    }

    public function render()
    {
        return view('livewire.admin.lab-types');
    }
}

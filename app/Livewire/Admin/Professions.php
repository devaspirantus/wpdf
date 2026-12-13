<?php

namespace App\Livewire\Admin;

use App\Actions\CreateProfession;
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

        $createProfession->handle($this->name, $this->branchId);
        $this->reset(['name', 'branchId']);
        $this->resetValidation();
        $this->dispatch('toast', message: 'تمت إضافة المهنة بنجاح', type: 'success');
    }

    public function render()
    {
        return view('livewire.admin.professions', [
            'professions' => Profession::query()->with('branch')->orderBy('name')->get(),
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}

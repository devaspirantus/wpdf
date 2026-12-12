<?php

namespace App\Livewire\Admin;

use App\Actions\CreateProfession;
use App\Enums\Role;
use App\Models\Profession;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Professions extends Component
{
    public string $name = '';

    public function boot(): void
    {
        abort_unless(auth()->user()?->role === Role::admin, 403, 'غير مصرح لك بالدخول لهذه المحطة');
    }

    public function create(CreateProfession $createProfession): void
    {
        $createProfession->handle($this->name);
        $this->reset('name');
        $this->resetValidation();
        $this->dispatch('toast', message: 'تمت إضافة المهنة بنجاح', type: 'success');
    }

    public function render()
    {
        return view('livewire.admin.professions', [
            'professions' => Profession::query()->orderBy('name')->get(),
        ]);
    }
}

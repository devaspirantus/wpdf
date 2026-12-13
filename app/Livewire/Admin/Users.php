<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Users extends Component
{
    public ?array $users = [];

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $role = '';

    public ?int $branchId = null;

    /**
     * @return array{label: string, value: string}[]
     */
    public static function roles(): array
    {
        return array_map(fn (Role $role): array => ['label' => $role->label(), 'value' => $role->value], Role::cases());
    }

    public function mount(): void
    {
        $this->loadUsers();
    }

    public function create(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::enum(Role::class)],
            'branchId' => ['nullable', 'integer', Rule::exists('branches', 'id')],
        ], [
            'branchId.exists' => 'الفرع المحدد غير صحيح',
        ]);

        User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
            'role' => $this->role,
            'branch_id' => $this->branchId,
        ]);

        $this->dispatch('toast', message: 'تم إنشاء المستخدم بنجاح', type: 'success');
        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $user = User::query()->findOrFail($id);

        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->password = '';
        $this->password_confirmation = '';
        $this->role = $user->role?->value ?? '';
        $this->branchId = $user->branch_id;
    }

    public function cancelEdit(): void
    {
        $this->resetForm();
    }

    public function update(): void
    {
        $user = User::query()->findOrFail($this->editingId);

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingId)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::enum(Role::class)],
            'branchId' => ['nullable', 'integer', Rule::exists('branches', 'id')],
        ], [
            'role.required' => 'يرجى اختيار دور للمستخدم',
            'branchId.exists' => 'الفرع المحدد غير صحيح',
        ]);

        if ($this->editingId === auth()->id() && $this->role !== Role::admin->value) {
            throw ValidationException::withMessages([
                'role' => 'لا يمكنك تغيير دورك الخاص من إدارة المستخدم',
            ]);
        }

        $user->fill([
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'branch_id' => $this->branchId,
        ]);

        if ($this->password !== '') {
            $user->password = $this->password;
        }

        $user->save();

        $this->dispatch('toast', message: 'تم تحديث المستخدم بنجاح', type: 'success');
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        if ($id === auth()->id()) {
            throw ValidationException::withMessages([
                'delete' => 'لا يمكنك حذف حسابك الخاص',
            ]);
        }

        User::query()->findOrFail($id)->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        $this->dispatch('toast', message: 'تم حذف المستخدم بنجاح', type: 'success');
        $this->loadUsers();
    }

    protected function resetForm(): void
    {
        $this->reset('editingId', 'name', 'email', 'password', 'password_confirmation', 'role', 'branchId');
        $this->loadUsers();
    }

    protected function loadUsers(): void
    {
        $this->users = User::query()
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->label(),
                'branch' => $user->branch?->name,
                'created_at' => $user->created_at?->format('d/m/Y'),
            ])
            ->values()
            ->all();
    }

    public function render()
    {
        return view('livewire.admin.users', [
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}

<?php

namespace App\Livewire\Admin;

use App\Actions\CreateTaskCard;
use App\Actions\DeleteTaskCard;
use App\Actions\UpdateTaskCard;
use App\Enums\Difficulty;
use App\Enums\Role;
use App\Models\Profession;
use App\Models\TaskCard;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class TaskCards extends Component
{
    public string $equipment = '';

    public string $scenario = '';

    public string $steps = '';

    public string $difficulty = Difficulty::easy->value;

    /** @var list<string> */
    public array $professions = [];

    public ?int $editingId = null;

    public function boot(): void
    {
        abort_unless(auth()->user()?->role === Role::admin, 403, 'غير مصرح لك بالدخول لهذه المحطة');
    }

    public function create(CreateTaskCard $action): void
    {
        $action->handle($this->equipment, $this->scenario, $this->steps, $this->difficultyEnum(), $this->professions);

        $this->resetForm();
        $this->dispatch('toast', message: 'تمت إضافة بطاقة المهمة وربطها بالمهن المحددة', type: 'success');
    }

    public function edit(int $id): void
    {
        $card = TaskCard::query()->findOrFail($id);

        $this->editingId = $card->id;
        $this->equipment = $card->equipment;
        $this->scenario = $card->scenario;
        $this->steps = $card->steps;
        $this->difficulty = $card->difficulty->value;
        $this->professions = DB::table('task_card_professions')
            ->where('task_card_id', $card->id)
            ->pluck('profession')
            ->values()
            ->all();
    }

    public function cancelEdit(): void
    {
        $this->resetForm();
    }

    public function update(UpdateTaskCard $action): void
    {
        $action->handle($this->editingId, $this->equipment, $this->scenario, $this->steps, $this->difficultyEnum(), $this->professions);

        $this->resetForm();
        $this->dispatch('toast', message: 'تم تحديث بطاقة المهمة', type: 'success');
    }

    public function delete(DeleteTaskCard $action, int $id): void
    {
        $action->handle($id);

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        $this->dispatch('toast', message: 'تم حذف بطاقة المهمة بنجاح', type: 'success');
    }

    public function render()
    {
        $cards = TaskCard::query()->orderBy('id')->get();
        $professionNames = DB::table('task_card_professions')
            ->whereIn('task_card_id', $cards->modelKeys())
            ->get()
            ->groupBy('task_card_id')
            ->map(fn ($rows) => $rows->pluck('profession')->all());

        return view('livewire.admin.task-cards', [
            'cards' => $cards,
            'professionNames' => $professionNames,
            'availableProfessions' => Profession::query()->orderBy('id')->pluck('name')->all(),
        ]);
    }

    private function difficultyEnum(): Difficulty
    {
        return match ($this->difficulty) {
            'medium' => Difficulty::medium,
            'hard' => Difficulty::hard,
            default => Difficulty::easy,
        };
    }

    private function resetForm(): void
    {
        $this->reset(['equipment', 'scenario', 'steps', 'professions', 'editingId']);
        $this->difficulty = Difficulty::easy->value;
        $this->resetValidation();
    }
}

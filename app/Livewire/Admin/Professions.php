<?php

namespace App\Livewire\Admin;

use App\Actions\CreateProfession;
use App\Actions\CreateTaskCard;
use App\Actions\DeleteProfession;
use App\Actions\DeleteTaskCard;
use App\Actions\UpdateTaskCard;
use App\Enums\Difficulty;
use App\Enums\Role;
use App\Models\Branch;
use App\Models\Profession;
use App\Models\TaskCard;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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

    public ?int $cardProfessionId = null;

    public ?int $editingCardId = null;

    public string $equipment = '';

    public string $scenario = '';

    public string $steps = '';

    public string $difficulty = Difficulty::easy->value;

    public ?int $lastCreatedCardId = null;

    public bool $cardFormOpen = false;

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

        if ($this->cardProfessionId === $id) {
            $this->closeCards();
        }

        $this->dispatch('toast', message: 'تم حذف المهنة بنجاح', type: 'success');
    }

    public function toggleCards(int $id): void
    {
        if ($this->cardProfessionId === $id) {
            $this->closeCards();

            return;
        }

        $this->cardProfessionId = $id;
        $this->cardFormOpen = false;
        $this->resetCardFields();
    }

    public function closeCards(): void
    {
        $this->cardProfessionId = null;
        $this->cardFormOpen = false;
        $this->resetCardFields();
    }

    public function openCardForm(): void
    {
        $this->cardFormOpen = true;
        $this->lastCreatedCardId = null;
        $this->resetValidation();
    }

    public function closeCardForm(): void
    {
        $this->cardFormOpen = false;
        $this->resetCardFields();
    }

    public function createCard(CreateTaskCard $createTaskCard): void
    {
        $this->validateCard();
        $profession = Profession::query()->findOrFail($this->cardProfessionId);

        $card = $createTaskCard->handle(
            $this->equipment,
            $this->scenario,
            $this->steps,
            $this->difficultyEnum(),
            [$profession->name],
        );

        $this->resetCardFields();
        $this->lastCreatedCardId = $card->id;
        $this->dispatch('toast', message: 'تمت إضافة بطاقة المهمة', type: 'success');
    }

    public function editCard(int $id): void
    {
        $card = TaskCard::query()->findOrFail($id);
        $professionName = DB::table('task_card_professions')->where('task_card_id', $card->id)->value('profession');

        $this->cardProfessionId = $professionName !== null
            ? (int) Profession::query()->where('name', $professionName)->value('id')
            : $this->cardProfessionId;
        $this->editingCardId = $card->id;
        $this->equipment = $card->equipment;
        $this->scenario = $card->scenario;
        $this->steps = $card->steps;
        $this->difficulty = $card->difficulty->value;
        $this->lastCreatedCardId = null;
        $this->cardFormOpen = true;
        $this->resetValidation();
    }

    public function cancelEditCard(): void
    {
        $this->closeCardForm();
    }

    public function updateCard(UpdateTaskCard $updateTaskCard): void
    {
        if (! $this->editingCardId) {
            return;
        }

        $this->validateCard();
        $card = TaskCard::query()->findOrFail($this->editingCardId);
        $professionName = DB::table('task_card_professions')->where('task_card_id', $card->id)->value('profession');

        $updateTaskCard->handle(
            $card->id,
            $this->equipment,
            $this->scenario,
            $this->steps,
            $this->difficultyEnum(),
            [$professionName],
        );

        $this->closeCardForm();
        $this->dispatch('toast', message: 'تم تحديث بطاقة المهمة', type: 'success');
    }

    public function deleteCard(DeleteTaskCard $deleteTaskCard, int $id): void
    {
        $deleteTaskCard->handle($id);

        if ($this->editingCardId === $id) {
            $this->resetCardFields();
        }

        $this->dispatch('toast', message: 'تم حذف بطاقة المهمة بنجاح', type: 'success');
    }

    public function render()
    {
        return view('livewire.admin.professions', [
            'professions' => Profession::query()->with('branches')->orderBy('name')->get(),
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'cardsByProfession' => $this->cardsByProfession(),
        ]);
    }

    private function validateCard(): void
    {
        $this->validate([
            'equipment' => ['required', 'string', 'max:5000'],
            'scenario' => ['required', 'string', 'max:5000'],
            'steps' => ['required', 'string', 'max:5000'],
        ], [
            'equipment.required' => 'هذا الحقل مطلوب',
            'scenario.required' => 'هذا الحقل مطلوب',
            'steps.required' => 'هذا الحقل مطلوب',
        ]);
    }

    /**
     * @return array<string, Collection<int, TaskCard>>
     */
    private function cardsByProfession(): array
    {
        $rows = DB::table('task_card_professions')->get(['task_card_id', 'profession']);
        $professionIds = Profession::query()->whereIn('name', $rows->pluck('profession')->unique()->all())
            ->pluck('id', 'name');

        return TaskCard::query()
            ->whereIn('id', $rows->pluck('task_card_id')->all())
            ->orderBy('id')
            ->get()
            ->groupBy(function (TaskCard $card) use ($rows, $professionIds): ?int {
                $name = $rows->firstWhere('task_card_id', $card->id)?->profession;

                return $name !== null ? $professionIds[$name] ?? null : null;
            })
            ->filter()
            ->map(fn ($cards) => $cards->values())
            ->all();
    }

    public function setDifficulty(string $value): void
    {
        $this->difficulty = match ($value) {
            'medium' => Difficulty::medium->value,
            'hard' => Difficulty::hard->value,
            default => Difficulty::easy->value,
        };
    }

    private function difficultyEnum(): Difficulty
    {
        return match ($this->difficulty) {
            'medium' => Difficulty::medium,
            'hard' => Difficulty::hard,
            default => Difficulty::easy,
        };
    }

    private function resetCardFields(): void
    {
        $this->editingCardId = null;
        $this->equipment = '';
        $this->scenario = '';
        $this->steps = '';
        $this->difficulty = Difficulty::easy->value;
        $this->resetValidation(['equipment', 'scenario', 'steps', 'difficulty']);
    }
}

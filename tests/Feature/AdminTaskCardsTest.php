<?php

namespace Tests\Feature;

use App\Actions\SaveEvaluation;
use App\Enums\CaseStatus;
use App\Enums\Difficulty;
use App\Enums\Role;
use App\Livewire\Admin\TaskCards;
use App\Models\Branch;
use App\Models\Profession;
use App\Models\TaskCard;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTaskCardsTest extends TestCase
{
    use RefreshDatabase;

    private function profession(): Profession
    {
        return Profession::query()->firstOrCreate(
            ['name' => 'فني صيانة كهربائية'],
            ['branch_id' => (int) Branch::query()->where('name', 'المقر الرئيسي')->value('id')],
        );
    }

    private function saveEvaluationFor(WorkerCase $case, ?TaskCard $card = null): void
    {
        $scores = [];
        foreach (SaveEvaluation::SECTIONS as $criteria) {
            foreach (array_keys($criteria) as $key) {
                $scores[$key] = 3;
            }
        }

        app(SaveEvaluation::class)->handle($case, $scores);

        if ($card !== null) {
            DB::table('evaluations')->where('case_id', $case->id)->update(['task_card_id' => $card->id]);
        }
    }

    public function test_admin_creates_a_task_card_linked_to_professions(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(TaskCards::class)
            ->set('equipment', 'مطرقة طوب، إزميل، معدات حماية شخصية')
            ->set('scenario', 'إظهار عملية اختيار الأدوات لقطع الطوب')
            ->set('steps', "1. ارتدِ معدات الحماية.\n2. قيّم حجم الطوب المطلوب.")
            ->set('difficulty', 'medium')
            ->set('professions', ['فني صيانة كهربائية'])
            ->call('create')
            ->assertHasNoErrors();

        $card = TaskCard::query()->where('scenario', 'إظهار عملية اختيار الأدوات لقطع الطوب')->firstOrFail();
        $this->assertSame(Difficulty::medium, $card->difficulty);
        $this->assertDatabaseHas('task_card_professions', [
            'task_card_id' => $card->id,
            'profession' => 'فني صيانة كهربائية',
        ]);
        $this->assertSame('1. ارتدِ معدات الحماية.
2. قيّم حجم الطوب المطلوب.', $card->steps);
    }

    public function test_creating_a_task_card_requires_every_field_and_at_least_one_profession(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(TaskCards::class)
            ->call('create')
            ->assertHasErrors(['equipment', 'scenario', 'steps', 'professions']);

        $this->assertSame(0, TaskCard::query()->count());
    }

    public function test_creating_a_task_card_with_an_unknown_profession_is_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(TaskCards::class)
            ->set('equipment', 'معدات')
            ->set('scenario', 'موقف')
            ->set('steps', 'خطوات')
            ->set('professions', ['مهنة غير موجودة'])
            ->call('create')
            ->assertHasErrors(['professions.0']);

        $this->assertSame(0, TaskCard::query()->count());
    }

    public function test_admin_updates_a_task_card_and_its_professions(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $card = TaskCard::factory()->create(['scenario' => 'قبل التعديل']);
        DB::table('task_card_professions')->insert([
            ['task_card_id' => $card->id, 'profession' => $this->profession()->name],
        ]);

        Livewire::test(TaskCards::class)
            ->call('edit', $card->id)
            ->assertSet('scenario', 'قبل التعديل')
            ->set('scenario', 'بعد التعديل')
            ->set('professions', [])
            ->call('update')
            ->assertHasErrors(['professions']);
        $this->assertSame('قبل التعديل', $card->fresh()->scenario);

        Livewire::test(TaskCards::class)
            ->call('edit', $card->id)
            ->set('scenario', 'بعد التعديل')
            ->set('professions', [$this->profession()->name])
            ->call('update')
            ->assertHasNoErrors();

        $this->assertSame('بعد التعديل', $card->fresh()->scenario);
        $this->assertDatabaseHas('task_card_professions', [
            'task_card_id' => $card->id,
            'profession' => $this->profession()->name,
        ]);
    }

    public function test_admin_can_delete_a_task_card_without_evaluations(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $card = TaskCard::factory()->create();
        DB::table('task_card_professions')->insert([
            ['task_card_id' => $card->id, 'profession' => $this->profession()->name],
        ]);

        Livewire::test(TaskCards::class)
            ->call('delete', $card->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('task_cards', ['id' => $card->id]);
        $this->assertDatabaseMissing('task_card_professions', ['task_card_id' => $card->id]);
    }

    public function test_admin_cannot_delete_a_task_card_used_in_an_evaluation(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $user = User::factory()->create(['role' => Role::practical]);
        $this->actingAs($user);
        $card = TaskCard::factory()->create();
        $case = WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'عامل',
            'passport_number' => 'P-CARD-DEL',
            'ticket_number' => 'T-CARD-DEL',
            'status' => CaseStatus::practical,
        ]);
        $this->saveEvaluationFor($case, $card);

        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        Livewire::test(TaskCards::class)
            ->call('delete', $card->id)
            ->assertHasErrors(['delete' => 'لا يمكن حذف البطاقة لوجود تقييمات مرتبطة بها.']);

        $this->assertDatabaseHas('task_cards', ['id' => $card->id]);
    }

    public function test_guests_and_non_admins_cannot_manage_task_cards(): void
    {
        $this->get('/admin/task-cards')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role' => Role::practical]));
        $this->get('/admin/task-cards')->assertForbidden();
        Livewire::test(TaskCards::class)->assertForbidden();
    }
}

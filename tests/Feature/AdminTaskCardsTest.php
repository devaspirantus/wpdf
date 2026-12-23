<?php

namespace Tests\Feature;

use App\Actions\SaveEvaluation;
use App\Enums\CaseStatus;
use App\Enums\Difficulty;
use App\Enums\Role;
use App\Livewire\Admin\Professions;
use App\Models\Profession;
use App\Models\TaskCard;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Task cards are managed from within the professions admin page, each card
 * belonging to exactly one profession. The card form is hidden by default
 * (cardFormOpen = false) and opened via openCardForm().
 */
class AdminTaskCardsTest extends TestCase
{
    use RefreshDatabase;

    private function professionName(): string
    {
        return 'فني صيانة كهربائية';
    }

    private function profession(): Profession
    {
        return Profession::query()->where('name', $this->professionName())->first()
            ?? Profession::factory()->create(['name' => $this->professionName()]);
    }

    private function attachCardToProfession(TaskCard $card): void
    {
        DB::table('task_card_professions')->insert([
            'task_card_id' => $card->id,
            'profession' => $this->professionName(),
        ]);
    }

    private function openCardsSection(Profession $profession): Testable
    {
        return Livewire::test(Professions::class)
            ->call('toggleCards', $profession->id);
    }

    private function saveEvaluationFor(WorkerCase $case, TaskCard $card): void
    {
        $scores = [];
        foreach (SaveEvaluation::SECTIONS as $criteria) {
            foreach (array_keys($criteria) as $key) {
                $scores[$key] = 3;
            }
        }

        app(SaveEvaluation::class)->handle($case, $scores, $card->id);
    }

    public function test_the_card_form_is_hidden_by_default_and_opened_on_demand(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $profession = $this->profession();

        $this->openCardsSection($profession)
            ->assertSee('بطاقات المهام العملية — '.$profession->name)
            ->assertSet('cardFormOpen', false)
            ->assertSee('إضافة أول بطاقة');

        Livewire::test(Professions::class)
            ->call('toggleCards', $profession->id)
            ->call('openCardForm')
            ->assertSet('cardFormOpen', true);
    }

    public function test_admin_creates_a_task_card_scoped_to_a_single_profession(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $profession = $this->profession();

        $this->openCardsSection($profession)
            ->call('openCardForm')
            ->assertSet('cardFormOpen', true)
            ->set('equipment', 'مطرقة طوب، إزميل، معدات حماية شخصية')
            ->set('scenario', 'إظهار عملية اختيار الأدوات لقطع الطوب')
            ->set('steps', "1. ارتدِ معدات الحماية.\n2. قيّم حجم الطوب المطلوب.")
            ->set('difficulty', 'medium')
            ->call('createCard')
            ->assertHasNoErrors();

        $card = TaskCard::query()->where('scenario', 'إظهار عملية اختيار الأدوات لقطع الطوب')->firstOrFail();
        $this->assertSame(Difficulty::medium, $card->difficulty);
        $this->assertSame("1. ارتدِ معدات الحماية.\n2. قيّم حجم الطوب المطلوب.", $card->steps);
        $this->assertSame(
            1,
            DB::table('task_card_professions')->where('task_card_id', $card->id)->count(),
            'the card must belong to exactly one profession',
        );
        $this->assertDatabaseHas('task_card_professions', [
            'task_card_id' => $card->id,
            'profession' => $profession->name,
        ]);
    }

    public function test_the_form_stays_open_after_create_to_allow_rapid_entry(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $profession = $this->profession();

        $result = $this->openCardsSection($profession)
            ->call('openCardForm')
            ->set('equipment', 'معدات أولية')
            ->set('scenario', 'موقف أول')
            ->set('steps', "1. خطوة\n2. خطوة")
            ->set('difficulty', 'easy')
            ->call('createCard')
            ->assertHasNoErrors();

        $card = TaskCard::query()->where('scenario', 'موقف أول')->firstOrFail();
        $this->assertTrue($result->instance()->cardFormOpen, 'the form must stay open for rapid entry');
        $this->assertSame($card->id, $result->instance()->lastCreatedCardId);
        $this->assertSame('', $result->instance()->scenario);

        $result->call('closeCardForm')->assertSet('cardFormOpen', false);
    }

    public function test_creating_a_task_card_requires_every_field(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $profession = $this->profession();

        $this->openCardsSection($profession)
            ->call('openCardForm')
            ->call('createCard')
            ->assertHasErrors(['equipment', 'scenario', 'steps'])
            ->assertSet('cardFormOpen', true);

        $this->assertSame(0, TaskCard::query()->count());
    }

    public function test_set_difficulty_only_accepts_valid_values(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $profession = $this->profession();

        $this->openCardsSection($profession)
            ->call('openCardForm')
            ->call('setDifficulty', 'medium')
            ->assertSet('difficulty', Difficulty::medium->value)
            ->call('setDifficulty', 'hard')
            ->assertSet('difficulty', Difficulty::hard->value)
            ->call('setDifficulty', 'bogus')
            ->assertSet('difficulty', Difficulty::easy->value);
    }

    public function test_admin_updates_a_task_card(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $profession = $this->profession();
        $card = TaskCard::factory()->create(['scenario' => 'قبل التعديل']);
        $this->attachCardToProfession($card);

        $this->openCardsSection($profession)
            ->call('editCard', $card->id)
            ->assertSet('cardFormOpen', true)
            ->assertSet('editingCardId', $card->id)
            ->assertSet('scenario', 'قبل التعديل')
            ->set('scenario', 'بعد التعديل')
            ->call('updateCard')
            ->assertHasNoErrors()
            ->assertSet('cardFormOpen', false);

        $this->assertSame('بعد التعديل', $card->fresh()->scenario);
        $this->assertDatabaseHas('task_card_professions', [
            'task_card_id' => $card->id,
            'profession' => $profession->name,
        ]);
    }

    public function test_updating_a_task_card_requires_every_field(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $this->profession();
        $card = TaskCard::factory()->create(['scenario' => 'موقف ثابت']);
        $this->attachCardToProfession($card);

        $this->openCardsSection($this->profession())
            ->call('editCard', $card->id)
            ->set('equipment', '')
            ->set('scenario', '')
            ->set('steps', '')
            ->call('updateCard')
            ->assertHasErrors(['equipment', 'scenario', 'steps'])
            ->assertSet('cardFormOpen', true);

        $this->assertSame('موقف ثابت', $card->fresh()->scenario);
    }

    public function test_cancel_editing_closes_the_card_form(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $card = TaskCard::factory()->create(['scenario' => 'موقف ثابت']);
        $this->attachCardToProfession($card);

        $result = $this->openCardsSection($this->profession())
            ->call('editCard', $card->id)
            ->assertSet('cardFormOpen', true)
            ->call('cancelEditCard')
            ->assertSet('cardFormOpen', false);

        $this->assertNull($result->instance()->editingCardId);
    }

    public function test_the_panel_closes_when_the_user_hits_close(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $profession = $this->profession();

        $this->openCardsSection($profession)
            ->call('openCardForm')
            ->assertSet('cardFormOpen', true)
            ->call('closeCards')
            ->assertSet('cardFormOpen', false);
    }

    public function test_admin_can_delete_a_task_card_without_evaluations(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $card = TaskCard::factory()->create();
        $this->attachCardToProfession($card);

        $this->openCardsSection($this->profession())
            ->call('deleteCard', $card->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('task_cards', ['id' => $card->id]);
        $this->assertDatabaseMissing('task_card_professions', ['task_card_id' => $card->id]);
    }

    public function test_admin_cannot_delete_a_task_card_used_in_an_evaluation(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::practical]));
        $card = TaskCard::factory()->create();
        $case = WorkerCase::create([
            'occupation' => $this->professionName(),
            'full_name' => 'عامل',
            'passport_number' => 'P-CARD-DEL',
            'ticket_number' => 'T-CARD-DEL',
            'status' => CaseStatus::practical,
        ]);
        $this->saveEvaluationFor($case, $card);

        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $this->openCardsSection($this->profession())
            ->call('deleteCard', $card->id)
            ->assertHasErrors(['delete' => 'لا يمكن حذف البطاقة لوجود تقييمات مرتبطة بها.']);

        $this->assertDatabaseHas('task_cards', ['id' => $card->id]);
    }

    public function test_the_cards_button_is_shown_for_every_profession_even_without_a_practical_station(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));
        $profession = Profession::factory()->create([
            'name' => 'محاسب',
            'requires_theory' => true,
            'requires_practical' => false,
        ]);

        Livewire::test(Professions::class)
            ->assertSee('بطاقات المهام')
            ->call('toggleCards', $profession->id)
            ->assertSee('بطاقات المهام العملية — '.$profession->name);
    }

    public function test_the_standalone_task_cards_page_is_removed(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        $this->get('/admin/task-cards')->assertNotFound();
    }
}

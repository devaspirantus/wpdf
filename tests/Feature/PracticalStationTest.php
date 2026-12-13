<?php

namespace Tests\Feature;

use App\Actions\SaveEvaluation;
use App\Actions\SignEvaluation;
use App\Actions\StoreCaseDocument;
use App\Enums\CaseStatus;
use App\Enums\Difficulty;
use App\Enums\Station;
use App\Livewire\CaseSearch;
use App\Livewire\PracticalStation;
use App\Models\TaskCard;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PracticalStationTest extends TestCase
{
    use RefreshDatabase;

    public const PNG_SIGNATURE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private User $user;

    private function actingAsUser(): User
    {
        $user = User::factory()->create(['role' => 'practical']);
        $this->actingAs($user);
        $this->user = $user;

        return $user;
    }

    private function createPracticalCase(): WorkerCase
    {
        return WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'سعيد حسن',
            'passport_number' => 'P7654321',
            'ticket_number' => 'T-3001',
            'status' => CaseStatus::practical,
        ]);
    }

    private function storePracticalPhoto(WorkerCase $case): void
    {
        app(StoreCaseDocument::class)->handle(
            $case,
            Station::practical,
            'practical_photo',
            UploadedFile::fake()->image('practical.png'),
            $this->user->id,
        );
    }

    private function saveEvaluation(WorkerCase $case): void
    {
        $scores = [];
        foreach (SaveEvaluation::SECTIONS as $criteria) {
            foreach (array_keys($criteria) as $key) {
                $scores[$key] = 3;
            }
        }

        app(SaveEvaluation::class)->handle($case, 'تصليح المضخة الرئيسية', Difficulty::medium, $scores);
    }

    private function signEvaluation(WorkerCase $case): void
    {
        app(SignEvaluation::class)->handle($case, self::PNG_SIGNATURE, self::PNG_SIGNATURE);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $case = $this->createPracticalCase();

        $this->get('/practical/'.$case->id)->assertRedirect('/login');
    }

    public function test_authenticated_user_sees_the_practical_screen(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        $this->get('/practical/'.$case->id)
            ->assertOk()
            ->assertSee('المختبر العملي')
            ->assertSee('سعيد حسن')
            ->assertSee('P7654321')
            ->assertSee('T-3001');
    }

    public function test_the_advance_button_is_disabled_until_the_photo_is_stored(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        $component = Livewire::test(PracticalStation::class, ['case' => $case]);

        $component->assertSeeHtml('wire:click="advance" disabled');

        $this->storePracticalPhoto($case);
        $component->dispatch('case-document-stored', caseId: $case->id);

        $component->assertSeeHtml('wire:click="advance" disabled');

        $this->saveEvaluation($case);
        $component->refresh();

        $component->assertSeeHtml('wire:click="advance" disabled');

        $this->signEvaluation($case);
        $component->refresh();

        $component->assertDontSeeHtml('wire:click="advance" disabled');
    }

    public function test_advance_moves_a_complete_case_to_review(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        $this->storePracticalPhoto($case);
        $this->saveEvaluation($case);
        $this->signEvaluation($case);
        $case = $case->fresh();

        $component = Livewire::test(PracticalStation::class, ['case' => $case])
            ->call('advance');

        $this->assertDatabaseHas('worker_cases', [
            'id' => $case->id,
            'status' => CaseStatus::review->value,
        ]);
        $this->assertTrue($component->instance()->advancedTo);
    }

    public function test_advance_is_blocked_server_side_and_shows_arabic_error(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        $component = Livewire::test(PracticalStation::class, ['case' => $case])
            ->call('advance')
            ->assertSee('المحطة المختبر العملي غير مكتملة: صورة الاختبار العملي، نموذج التقييم، التوقيعان على النموذج');

        $this->assertSame(
            ['صورة الاختبار العملي', 'نموذج التقييم', 'التوقيعان على النموذج'],
            $component->instance()->missingRequirements,
        );
        $this->assertDatabaseHas('worker_cases', [
            'id' => $case->id,
            'status' => CaseStatus::practical->value,
        ]);
    }

    public function test_case_search_shows_practical_link_for_practical_cases(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        Livewire::test(CaseSearch::class)
            ->set('ticketNumber', $case->ticket_number)
            ->call('search')
            ->assertSee('الانتقال إلى المختبر العملي');
    }

    public function test_case_search_hides_practical_link_for_other_statuses(): void
    {
        $this->actingAsUser();
        $case = WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'أحمد',
            'passport_number' => 'P9999999',
            'ticket_number' => 'T-3002',
            'status' => CaseStatus::theory,
        ]);

        Livewire::test(CaseSearch::class)
            ->set('ticketNumber', $case->ticket_number)
            ->call('search')
            ->assertDontSee('الانتقال إلى المختبر العملي');
    }

    public function test_practical_station_lists_task_cards_for_the_profession(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();
        $matched = TaskCard::factory()->hard()->create([
            'equipment' => 'بطاقة مطابقة',
            'scenario' => 'موقف البطاقة المطابقة',
            'steps' => 'خطوات البطاقة المطابقة',
        ]);
        DB::table('task_card_professions')->insert([
            ['task_card_id' => $matched->id, 'profession' => $case->occupation],
        ]);
        TaskCard::factory()->medium()->create(['scenario' => 'بطاقة مهن أخرى']);

        Livewire::test(PracticalStation::class, ['case' => $case])
            ->assertSee('بطاقات المهام المرجعية')
            ->assertSee('موقف البطاقة المطابقة')
            ->assertSee('خطوات البطاقة المطابقة')
            ->assertSee('صعب')
            ->assertDontSee('بطاقة مهن أخرى');
    }

    public function test_practical_station_shows_no_task_cards_panel_when_none_exist(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        Livewire::test(PracticalStation::class, ['case' => $case])
            ->assertDontSee('بطاقات المهام المرجعية')
            ->assertDontSee('بطاقة الاختبار');
    }

    public function test_selecting_a_task_card_fills_task_and_difficulty(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();
        $card = TaskCard::factory()->easy()->create([
            'equipment' => 'مطرقة طوب',
            'scenario' => 'إظهار عملية اختيار الأدوات لقطع الطوب',
            'steps' => 'خطوات',
        ]);
        DB::table('task_card_professions')->insert([
            ['task_card_id' => $card->id, 'profession' => $case->occupation],
        ]);

        $component = Livewire::test(PracticalStation::class, ['case' => $case])
            ->set('taskCardId', $card->id)
            ->call('selectTaskCard');

        $this->assertSame($card->id, $component->instance()->taskCardId);
        $this->assertSame('إظهار عملية اختيار الأدوات لقطع الطوب', $component->instance()->task);
        $this->assertSame($card->difficulty->value, $component->instance()->difficulty);
    }

    public function test_task_card_selection_persists_on_the_evaluation(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();
        $card = TaskCard::factory()->medium()->create();
        DB::table('task_card_professions')->insert([
            ['task_card_id' => $card->id, 'profession' => $case->occupation],
        ]);
        $scores = [];
        foreach (SaveEvaluation::SECTIONS as $criteria) {
            foreach (array_keys($criteria) as $key) {
                $scores[$key] = 3;
            }
        }

        $component = Livewire::test(PracticalStation::class, ['case' => $case])
            ->set('task', 'إظهار عملية اختيار الأدوات')
            ->set('difficulty', Difficulty::medium)
            ->set('taskCardId', $card->id)
            ->set('scores', $scores)
            ->call('saveEvaluation')
            ->assertSee('تم حفظ التقييم بنجاح', false)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('evaluations', [
            'case_id' => $case->id,
            'task_card_id' => $card->id,
        ]);
    }

    public function test_selecting_a_task_card_after_signing_keeps_the_saved_card(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();
        $card = TaskCard::factory()->hard()->create(['scenario' => 'موقف محفظ']);
        DB::table('task_card_professions')->insert([
            ['task_card_id' => $card->id, 'profession' => $case->occupation],
        ]);
        $this->storePracticalPhoto($case);
        $scores = [];
        foreach (SaveEvaluation::SECTIONS as $criteria) {
            foreach (array_keys($criteria) as $key) {
                $scores[$key] = 3;
            }
        }
        app(SaveEvaluation::class)->handle($case, 'موقف محفظ', Difficulty::medium, $scores, $card->id);
        $this->signEvaluation($case);

        $component = Livewire::test(PracticalStation::class, ['case' => $case])
            ->set('taskCardId', $card->id)
            ->call('selectTaskCard')
            ->assertSee('تم توقيع النموذج من المقيّم والعامل — النموذج مقفل')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('evaluations', [
            'case_id' => $case->id,
            'task_card_id' => $card->id,
            'task' => 'موقف محفظ',
            'difficulty' => Difficulty::medium->value,
        ]);
    }
}

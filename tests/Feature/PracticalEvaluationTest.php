<?php

namespace Tests\Feature;

use App\Actions\AssignEvaluationTemplate;
use App\Actions\CreateEvaluationTemplate;
use App\Actions\SaveEvaluation;
use App\Enums\CaseStatus;
use App\Livewire\PracticalStation;
use App\Models\Evaluation;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PracticalEvaluationTest extends TestCase
{
    use RefreshDatabase;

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

    private function validScores(int $value = 3): array
    {
        $scores = [];
        foreach (SaveEvaluation::SECTIONS as $criteria) {
            foreach (array_keys($criteria) as $key) {
                $scores[$key] = $value;
            }
        }

        return $scores;
    }

    public function test_a_practitioner_can_save_an_evaluation_via_the_form(): void
    {
        $user = $this->actingAsUser();
        $case = $this->createPracticalCase();

        $component = Livewire::test(PracticalStation::class, ['case' => $case])
            ->set('scores', $this->validScores(4))
            ->call('saveEvaluation')
            ->assertHasNoErrors();

        $this->assertTrue($component->instance()->evaluationSaved);
        $this->assertDatabaseCount('evaluations', 1);
        $this->assertDatabaseHas('evaluations', [
            'case_id' => $case->id,
            'evaluator_name' => $user->name,
            'evaluator_id_number' => $user->email,
        ]);

        $evaluation = $case->evaluation()->first();
        $this->assertSame($this->validScores(4), $evaluation->scores);
        $this->assertNull($evaluation->signed_at);
    }

    public function test_score_changes_are_not_persisted_until_explicit_save(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        $component = Livewire::test(PracticalStation::class, ['case' => $case])
            ->set('scores', $this->validScores(4));

        $this->assertDatabaseCount('evaluations', 0);
        $this->assertFalse($component->instance()->evaluationSaved);

        $component->call('saveEvaluation');

        $this->assertDatabaseCount('evaluations', 1);
        $this->assertSame($this->validScores(4), $case->evaluation()->first()->scores);
    }

    public function test_saving_an_existing_evaluation_updates_it(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        $initial = app(SaveEvaluation::class)->handle($case, $this->validScores(1));
        $this->assertNotEmpty($initial->id);
        $case = $case->fresh();

        $component = Livewire::test(PracticalStation::class, ['case' => $case])
            ->assertSet('scores', $this->validScores(1))
            ->set('scores', $this->validScores(5))
            ->call('saveEvaluation')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('evaluations', 1);
        $this->assertSame($this->validScores(5), $case->evaluation()->first()->scores);
    }

    public function test_scores_open_unrecorded_when_no_evaluation_exists(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        $expected = [];
        foreach (SaveEvaluation::SECTIONS as $criteria) {
            foreach (array_keys($criteria) as $key) {
                $expected[$key] = null;
            }
        }

        $component = Livewire::test(PracticalStation::class, ['case' => $case])
            ->assertSet('scores', $expected);

        $this->assertDatabaseCount('evaluations', 0);
    }

    public function test_the_save_button_is_always_enabled_and_the_server_rejects_incomplete_scores(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        $component = Livewire::test(PracticalStation::class, ['case' => $case])
            ->assertSee('حفظ التقييم')
            ->assertDontSee('اختر درجة (0–5) لكل معيار لتفعيل حفظ النموذج');

        if (preg_match('/<button[^>]*disabled[^>]*>\s*حفظ التقييم/', $component->html())) {
            $this->fail('The save button must be enabled on page load.');
        }

        $scores = $this->validScores(3);
        $scores[13] = null;

        $component
            ->set('scores', $scores)
            ->call('saveEvaluation')
            ->assertHasErrors(['scores.13']);

        $this->assertDatabaseCount('evaluations', 0);
    }

    public function test_an_explicit_zero_score_is_a_valid_score(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        Livewire::test(PracticalStation::class, ['case' => $case])
            ->set('scores', $this->validScores(0))
            ->call('saveEvaluation')
            ->assertHasNoErrors();

        $this->assertSame($this->validScores(0), $case->evaluation()->first()->scores);
    }

    public function test_saving_with_an_unrecorded_score_is_rejected(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        $scores = $this->validScores(3);
        $scores[5] = '';

        $component = Livewire::test(PracticalStation::class, ['case' => $case])
            ->set('scores', $scores)
            ->call('saveEvaluation')
            ->assertHasErrors(['scores.5']);

        $this->assertDatabaseCount('evaluations', 0);
    }

    public function test_a_missing_score_is_rejected(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        $scores = $this->validScores();
        unset($scores[1]);

        $component = Livewire::test(PracticalStation::class, ['case' => $case])
            ->set('scores', $scores)
            ->call('saveEvaluation')
            ->assertHasErrors(['scores.1']);

        $this->assertDatabaseCount('evaluations', 0);
    }

    public function test_an_out_of_scale_score_is_rejected(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        $scores = $this->validScores();
        $scores[1] = 7;

        $component = Livewire::test(PracticalStation::class, ['case' => $case])
            ->set('scores', $scores)
            ->call('saveEvaluation')
            ->assertHasErrors(['scores.1']);

        $this->assertDatabaseCount('evaluations', 0);
    }

    public function test_a_signed_evaluation_is_locked(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        $signed = Evaluation::create([
            'case_id' => $case->id,
            'scores' => $this->validScores(3),
            'evaluator_name' => 'مقيّم',
            'evaluator_id_number' => 'eval@example.com',
            'evaluator_signature' => 'sig',
            'worker_signature' => 'sig',
            'signed_at' => now(),
        ]);

        $component = Livewire::test(PracticalStation::class, ['case' => $case])
            ->set('scores', $this->validScores(2))
            ->call('saveEvaluation')
            ->assertHasErrors(['scores']);

        $fresh = Evaluation::find($signed->id);
        $this->assertSame($this->validScores(3), $fresh->scores);
        $this->assertNotNull($fresh->signed_at);
    }

    public function test_practical_station_uses_the_workers_saved_template_for_display_and_scoring(): void
    {
        $this->actingAsUser();
        $template = app(CreateEvaluationTemplate::class)->handle(
            'نموذج فني الكهرباء',
            ['فني صيانة كهربائية'],
            [['title' => 'الفحص الكهربائي', 'criteria' => ['اختبار العزل', 'فحص التوصيلات']]],
        );
        $assignment = app(AssignEvaluationTemplate::class)->handle(
            'فني صيانة كهربائية',
            true,
            $template->id,
        );
        $case = WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'سعيد حسن',
            'passport_number' => 'P-TEMPLATE',
            'ticket_number' => 'T-TEMPLATE',
            'status' => CaseStatus::practical,
            ...$assignment,
        ]);

        $template->update([
            'name' => 'اسم جديد',
            'criteria' => [['title' => 'تغيّر', 'criteria' => ['معيار متغيّر']]],
        ]);

        Livewire::test(PracticalStation::class, ['case' => $case])
            ->assertSee('نموذج فني الكهرباء')
            ->assertSee('الفحص الكهربائي')
            ->assertSee('اختبار العزل')
            ->assertDontSee('معيار متغيّر')
            ->set('scores', [1 => 5, 2 => 3])
            ->call('saveEvaluation')
            ->assertHasNoErrors();

        $this->assertSame([1 => 5, 2 => 3], $case->evaluation()->firstOrFail()->scores);
    }

    public function test_practical_evaluation_requires_every_score_in_the_saved_template(): void
    {
        $this->actingAsUser();
        $template = app(CreateEvaluationTemplate::class)->handle(
            'نموذج اختبار قصير',
            ['فني صيانة كهربائية'],
            [['title' => 'الفحص الكهربائي', 'criteria' => ['اختبار العزل', 'فحص التوصيلات']]],
        );
        $assignment = app(AssignEvaluationTemplate::class)->handle(
            'فني صيانة كهربائية',
            true,
            $template->id,
        );
        $case = WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'سعيد حسن',
            'passport_number' => 'P-MISSING-SCORE',
            'ticket_number' => 'T-MISSING-SCORE',
            'status' => CaseStatus::practical,
            ...$assignment,
        ]);

        Livewire::test(PracticalStation::class, ['case' => $case])
            ->set('scores', [1 => 4])
            ->call('saveEvaluation')
            ->assertHasErrors('scores.2');

        $this->assertDatabaseCount('evaluations', 0);
    }

    public function test_the_unsaved_evaluation_notice_is_shown_until_an_evaluation_is_saved(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        $component = Livewire::test(PracticalStation::class, ['case' => $case])
            ->assertSee('لم يتم حفظ التقييم بعد.');

        $component
            ->set('scores', $this->validScores(4))
            ->call('saveEvaluation')
            ->assertHasNoErrors()
            ->assertDontSee('لم يتم حفظ التقييم بعد.');

        $this->assertDatabaseCount('evaluations', 1);
    }

    public function test_a_failed_save_shows_the_unrated_criteria_banner_and_per_criterion_message(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        $scores = $this->validScores(3);
        $scores[5] = '';

        Livewire::test(PracticalStation::class, ['case' => $case])
            ->assertDontSee('الرجاء تقييم المعايير التالية قبل الحفظ:')
            ->set('scores', $scores)
            ->call('saveEvaluation')
            ->assertHasErrors(['scores.5'])
            ->assertSee('الرجاء تقييم المعايير التالية قبل الحفظ:')
            ->assertSee('معيار رقم 5 — اختر درجة من 0 إلى 5');

        $this->assertDatabaseCount('evaluations', 0);
    }
}

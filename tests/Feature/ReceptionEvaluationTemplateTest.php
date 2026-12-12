<?php

namespace Tests\Feature;

use App\Actions\AssignEvaluationTemplate;
use App\Actions\CreateEvaluationTemplate;
use App\Actions\CreateWorkerCase;
use App\Actions\SaveEvaluation;
use App\Enums\CaseStatus;
use App\Enums\Difficulty;
use App\Livewire\PracticalStation;
use App\Livewire\Reception\DashboardCases;
use App\Models\EvaluationTemplate;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReceptionEvaluationTemplateTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsReception(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'reception']));
    }

    private function createTemplate(string $name, string $profession): EvaluationTemplate
    {
        return app(CreateEvaluationTemplate::class)->handle(
            $name,
            [$profession],
            [['title' => 'القسم', 'criteria' => ['المعيار الخاص بالمهنة']]],
        );
    }

    private function defaultTemplateId(): int
    {
        return (int) EvaluationTemplate::query()->where('name', 'النموذج الافتراضي')->firstOrFail()->id;
    }

    public function test_practical_only_sees_templates_linked_to_the_selected_profession(): void
    {
        $this->actingAsReception();
        $coolingTemplate = $this->createTemplate('قالب التبريد', 'فني تكييف وتبريد');
        $case = app(CreateWorkerCase::class)->handle('عامل', 'فني صيانة كهربائية', 'P-TPL', 'T-TPL');
        $case->update(['status' => CaseStatus::practical]);
        $this->actingAs(User::factory()->create(['role' => 'practical']));

        Livewire::test(PracticalStation::class, ['case' => $case])
            ->assertDontSee('قالب التبريد');
        $case->update(['occupation' => 'فني تكييف وتبريد']);
        Livewire::test(PracticalStation::class, ['case' => $case->fresh()])
            ->assertSee('قالب التبريد');

        $this->assertDatabaseHas('evaluation_template_professions', [
            'evaluation_template_id' => $coolingTemplate->id,
            'profession' => 'فني تكييف وتبريد',
        ]);
    }

    public function test_server_rejects_a_template_not_linked_to_the_workers_profession(): void
    {
        $this->actingAsReception();
        $coolingTemplate = $this->createTemplate('قالب التبريد', 'فني تكييف وتبريد');
        $case = app(CreateWorkerCase::class)->handle('عامل', 'فني صيانة كهربائية', 'P-INVALID-TEMPLATE', 'T-INVALID-TEMPLATE');
        $case->update(['status' => CaseStatus::practical]);
        $this->actingAs(User::factory()->create(['role' => 'practical']));

        Livewire::test(PracticalStation::class, ['case' => $case])
            ->set('evaluationTemplateId', $coolingTemplate->id)
            ->call('selectTemplate')
            ->assertHasErrors('evaluationTemplateId');

        $this->assertNull($case->fresh()->evaluation_template_id);
    }

    public function test_changed_occupation_is_used_for_practical_template_selection(): void
    {
        $this->actingAsReception();
        $coolingTemplate = $this->createTemplate('قالب التبريد', 'فني تكييف وتبريد');
        $case = app(CreateWorkerCase::class)->handle(
            'عامل',
            'فني صيانة كهربائية',
            'P-CHANGE-TEMPLATE',
            'T-CHANGE-TEMPLATE',
        );

        Livewire::test(DashboardCases::class)
            ->call('edit', $case->id)
            ->set('occupation', 'فني تكييف وتبريد')
            ->call('update')
            ->assertHasNoErrors();

        $case->refresh()->update(['status' => CaseStatus::practical]);
        $this->actingAs(User::factory()->create(['role' => 'practical']));
        Livewire::test(PracticalStation::class, ['case' => $case->fresh()])
            ->set('evaluationTemplateId', $coolingTemplate->id)
            ->call('selectTemplate')
            ->assertHasNoErrors();

        $updated = $case->fresh();
        $this->assertSame('فني تكييف وتبريد', $updated->occupation);
        $this->assertSame($coolingTemplate->id, $updated->evaluation_template_id);
        $this->assertSame('قالب التبريد', $updated->evaluation_template_snapshot['name']);
        $this->assertSame(
            [['title' => 'القسم', 'criteria' => ['المعيار الخاص بالمهنة']]],
            $updated->evaluation_template_snapshot['criteria'],
        );
    }

    public function test_occupation_and_template_cannot_be_changed_after_template_selection(): void
    {
        $this->actingAsReception();
        $case = app(CreateWorkerCase::class)->handle(
            'عامل',
            'فني صيانة كهربائية',
            'P-LOCK-TEMPLATE',
            'T-LOCK-TEMPLATE',
        );
        $case->forceFill(app(AssignEvaluationTemplate::class)->handle($case->occupation, true, $this->defaultTemplateId()))->save();
        $case->update(['status' => CaseStatus::practical]);

        Livewire::test(DashboardCases::class)
            ->call('edit', $case->id)
            ->assertSet('canChangeOccupation', false)
            ->set('occupation', 'فني تكييف وتبريد')
            ->call('update')
            ->assertHasErrors(['occupation']);

        $updated = $case->fresh();
        $this->assertSame('فني صيانة كهربائية', $updated->occupation);
        $this->assertSame($this->defaultTemplateId(), $updated->evaluation_template_id);
        $this->assertSame('النموذج الافتراضي', $updated->evaluation_template_snapshot['name']);
    }

    public function test_reception_can_change_occupation_before_practical_template_selection(): void
    {
        $this->actingAsReception();

        foreach ([CaseStatus::theory, CaseStatus::practical] as $status) {
            $case = app(CreateWorkerCase::class)->handle(
                'عامل', 'فني صيانة كهربائية', 'P-'.$status->value, 'T-'.$status->value,
            );
            $case->update(['status' => $status]);

            Livewire::test(DashboardCases::class)
                ->call('edit', $case->id)
                ->assertSet('canChangeOccupation', true)
                ->set('occupation', 'فني تكييف وتبريد')
                ->call('update')
                ->assertHasNoErrors();

            $this->assertSame('فني تكييف وتبريد', $case->fresh()->occupation);
        }
    }

    public function test_occupation_cannot_change_after_an_evaluation_is_saved_without_a_template(): void
    {
        $this->actingAsReception();
        $case = app(CreateWorkerCase::class)->handle('عامل', 'فني صيانة كهربائية', 'P-EVAL-LOCK', 'T-EVAL-LOCK');
        $case->update(['status' => CaseStatus::practical]);
        app(SaveEvaluation::class)->handle(
            $case,
            'المهمة',
            Difficulty::easy,
            array_fill(1, 13, 3),
        );

        Livewire::test(DashboardCases::class)
            ->call('edit', $case->id)
            ->assertSet('canChangeOccupation', false)
            ->set('occupation', 'فني تكييف وتبريد')
            ->call('update')
            ->assertHasErrors(['occupation']);

        $this->assertSame('فني صيانة كهربائية', $case->fresh()->occupation);
    }

    public function test_reception_cannot_save_a_stale_occupation_change_after_template_selection(): void
    {
        $this->actingAsReception();
        $case = app(CreateWorkerCase::class)->handle('عامل', 'فني صيانة كهربائية', 'P-STALE', 'T-STALE');
        $case->update(['status' => CaseStatus::practical]);
        $component = Livewire::test(DashboardCases::class)->call('edit', $case->id);
        $case->forceFill(app(AssignEvaluationTemplate::class)->handle($case->occupation, true, $this->defaultTemplateId()))->save();

        $component->set('occupation', 'فني تكييف وتبريد')
            ->call('update')
            ->assertHasErrors(['occupation']);

        $this->assertSame('فني صيانة كهربائية', $case->fresh()->occupation);
        $this->assertSame($this->defaultTemplateId(), $case->fresh()->evaluation_template_id);
    }

    public function test_reception_rejects_an_invalid_occupation_before_practical(): void
    {
        $this->actingAsReception();
        $case = app(CreateWorkerCase::class)->handle('عامل', 'فني صيانة كهربائية', 'P-INVALID', 'T-INVALID');
        $case->update(['status' => CaseStatus::theory]);

        Livewire::test(DashboardCases::class)
            ->call('edit', $case->id)
            ->set('occupation', 'مهنة غير معتمدة')
            ->call('update')
            ->assertHasErrors(['occupation']);

        $this->assertSame('فني صيانة كهربائية', $case->fresh()->occupation);
    }

    public function test_reception_update_can_omit_a_template_for_a_practical_case(): void
    {
        $this->actingAsReception();
        $case = WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'عامل',
            'passport_number' => 'P-OMIT-TEMPLATE',
            'ticket_number' => 'T-OMIT-TEMPLATE',
            'status' => CaseStatus::reception,
        ]);

        Livewire::test(DashboardCases::class)
            ->call('edit', $case->id)
            ->call('update')
            ->assertHasNoErrors();

        $this->assertNull($case->fresh()->evaluation_template_id);
    }
}

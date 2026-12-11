<?php

namespace Tests\Feature;

use App\Actions\AssignEvaluationTemplate;
use App\Actions\CreateEvaluationTemplate;
use App\Actions\CreateWorkerCase;
use App\Enums\CaseStatus;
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

    public function test_occupation_and_template_cannot_be_changed_after_leaving_reception(): void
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
            ->set('occupation', 'فني تكييف وتبريد')
            ->call('update')
            ->assertHasNoErrors();

        $updated = $case->fresh();
        $this->assertSame('فني صيانة كهربائية', $updated->occupation);
        $this->assertSame($this->defaultTemplateId(), $updated->evaluation_template_id);
        $this->assertSame('النموذج الافتراضي', $updated->evaluation_template_snapshot['name']);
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

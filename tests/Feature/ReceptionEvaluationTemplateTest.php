<?php

namespace Tests\Feature;

use App\Actions\CreateEvaluationTemplate;
use App\Actions\CreateWorkerCase;
use App\Enums\CaseStatus;
use App\Livewire\Dashboard;
use App\Livewire\Reception\WorkerCases;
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

    public function test_reception_only_sees_templates_linked_to_the_selected_profession(): void
    {
        $this->actingAsReception();
        $coolingTemplate = $this->createTemplate('قالب التبريد', 'فني تكييف وتبريد');

        Livewire::test(Dashboard::class)
            ->set('occupation', 'فني صيانة كهربائية')
            ->assertSee('النموذج الافتراضي')
            ->assertDontSee('قالب التبريد')
            ->set('occupation', 'فني تكييف وتبريد')
            ->assertSee('قالب التبريد')
            ->assertSet('evaluationTemplateId', null);

        $this->assertDatabaseHas('evaluation_template_professions', [
            'evaluation_template_id' => $coolingTemplate->id,
            'profession' => 'فني تكييف وتبريد',
        ]);
    }

    public function test_server_rejects_a_template_not_linked_to_the_workers_profession(): void
    {
        $this->actingAsReception();
        $coolingTemplate = $this->createTemplate('قالب التبريد', 'فني تكييف وتبريد');

        Livewire::test(Dashboard::class)
            ->set('fullName', 'عامل')
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('passportNumber', 'P-INVALID-TEMPLATE')
            ->set('ticketNumber', 'T-INVALID-TEMPLATE')
            ->set('evaluationTemplateId', $coolingTemplate->id)
            ->call('create')
            ->assertHasErrors('evaluationTemplateId');

        $this->assertDatabaseCount('worker_cases', 0);
    }

    public function test_changing_the_occupation_before_leaving_reception_replaces_the_snapshot(): void
    {
        $this->actingAsReception();
        $coolingTemplate = $this->createTemplate('قالب التبريد', 'فني تكييف وتبريد');
        $case = app(CreateWorkerCase::class)->handle(
            'عامل',
            'فني صيانة كهربائية',
            'P-CHANGE-TEMPLATE',
            'T-CHANGE-TEMPLATE',
            evaluationTemplateId: $this->defaultTemplateId(),
        );

        Livewire::test(WorkerCases::class)
            ->call('edit', $case->id)
            ->set('occupation', 'فني تكييف وتبريد')
            ->assertSet('evaluationTemplateId', null)
            ->set('evaluationTemplateId', $coolingTemplate->id)
            ->call('update')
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
        $coolingTemplate = $this->createTemplate('قالب التبريد', 'فني تكييف وتبريد');
        $case = app(CreateWorkerCase::class)->handle(
            'عامل',
            'فني صيانة كهربائية',
            'P-LOCK-TEMPLATE',
            'T-LOCK-TEMPLATE',
            evaluationTemplateId: $this->defaultTemplateId(),
        );
        $case->update(['status' => CaseStatus::practical]);

        Livewire::test(WorkerCases::class)
            ->call('edit', $case->id)
            ->set('occupation', 'فني تكييف وتبريد')
            ->set('evaluationTemplateId', $coolingTemplate->id)
            ->call('update')
            ->assertHasNoErrors();

        $updated = $case->fresh();
        $this->assertSame('فني صيانة كهربائية', $updated->occupation);
        $this->assertSame($this->defaultTemplateId(), $updated->evaluation_template_id);
        $this->assertSame('النموذج الافتراضي', $updated->evaluation_template_snapshot['name']);
    }

    public function test_reception_update_cannot_omit_a_template_for_a_practical_case(): void
    {
        $this->actingAsReception();
        $case = WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'عامل',
            'passport_number' => 'P-OMIT-TEMPLATE',
            'ticket_number' => 'T-OMIT-TEMPLATE',
            'status' => CaseStatus::reception,
        ]);

        Livewire::test(WorkerCases::class)
            ->call('edit', $case->id)
            ->call('update')
            ->assertHasErrors('evaluationTemplateId');

        $this->assertNull($case->fresh()->evaluation_template_id);
    }
}

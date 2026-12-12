<?php

namespace Tests\Feature;

use App\Actions\CreateEvaluationTemplate;
use App\Enums\CaseStatus;
use App\Livewire\PracticalStation;
use App\Models\EvaluationTemplate;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PracticalEvaluationTemplateTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private function actingAsUser(): User
    {
        $this->user = User::factory()->create(['role' => 'practical']);

        $this->actingAs($this->user);

        return $this->user;
    }

    private function createPracticalCase(?int $templateId = null): WorkerCase
    {
        return WorkerCase::create([
            'full_name' => 'سعيد حسن',
            'passport_number' => 'P1234567',
            'occupation' => 'فني صيانة كهربائية',
            'ticket_number' => 'T-TPL-001',
            'status' => CaseStatus::practical,
            'has_practical' => true,
            'evaluation_template_id' => $templateId,
        ]);
    }

    private function createTemplate(string $name, array $professions): EvaluationTemplate
    {
        return app(CreateEvaluationTemplate::class)->handle(
            $name,
            $professions,
            [
                [
                    'title' => 'الأساسيات',
                    'criteria' => [
                        'معيار 1',
                        'معيار 2',
                    ],
                ],
            ]
        );
    }

    public function test_template_select_is_shown_when_no_template_is_assigned(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();
        $template = $this->createTemplate('نموذج فني كهرباء', ['فني صيانة كهربائية']);

        Livewire::test(PracticalStation::class, ['case' => $case])
            ->assertSet('evaluationTemplateId', null)
            ->assertSee('— النموذج الافتراضي —')
            ->assertSee($template->name);
    }

    public function test_selecting_a_template_assigns_snapshot_to_the_case(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();
        $template = $this->createTemplate('نموذج فني كهرباء', ['فني صيانة كهربائية']);

        Livewire::test(PracticalStation::class, ['case' => $case])
            ->set('evaluationTemplateId', $template->id)
            ->call('selectTemplate');

        $fresh = $case->fresh();
        $this->assertSame($template->id, $fresh->evaluation_template_id);
        $this->assertNotNull($fresh->evaluation_template_snapshot);
        $this->assertSame($template->name, $fresh->evaluation_template_snapshot['name']);
    }

    public function test_select_template_with_no_selection_is_a_noop(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        Livewire::test(PracticalStation::class, ['case' => $case])
            ->call('selectTemplate');

        $fresh = $case->fresh();
        $this->assertNull($fresh->evaluation_template_id);
        $this->assertNull($fresh->evaluation_template_snapshot);
    }

    public function test_available_templates_are_scoped_to_the_case_occupation(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        $this->createTemplate('نموذج كهرباء', ['فني صيانة كهربائية']);
        $this->createTemplate('نموذج تكييف', ['فني تكييف وتبريد']);

        Livewire::test(PracticalStation::class, ['case' => $case])
            ->assertSee('نموذج كهرباء')
            ->assertDontSee('نموذج تكييف');
    }

    public function test_selecting_a_template_from_a_different_occupation_is_rejected(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();

        $otherTemplate = $this->createTemplate('نموذج تكييف', ['فني تكييف وتبريد']);

        Livewire::test(PracticalStation::class, ['case' => $case])
            ->set('evaluationTemplateId', $otherTemplate->id)
            ->call('selectTemplate')
            ->assertHasErrors(['evaluationTemplateId' => 'النموذج المختار غير مرتبط بالمهنة المحددة']);

        $fresh = $case->fresh();
        $this->assertNull($fresh->evaluation_template_id);
        $this->assertNull($fresh->evaluation_template_snapshot);
    }

    public function test_stale_practical_form_cannot_select_a_template_for_the_previous_occupation(): void
    {
        $this->actingAsUser();
        $case = $this->createPracticalCase();
        $template = $this->createTemplate('نموذج كهرباء', ['فني صيانة كهربائية']);
        $component = Livewire::test(PracticalStation::class, ['case' => $case]);
        $case->update(['occupation' => 'فني تكييف وتبريد']);

        $component->set('evaluationTemplateId', $template->id)
            ->call('selectTemplate')
            ->assertHasErrors(['evaluationTemplateId']);

        $this->assertNull($case->fresh()->evaluation_template_id);
    }
}

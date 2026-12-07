<?php

namespace Tests\Feature;

use App\Enums\CaseStatus;
use App\Livewire\Reception\WorkerCases;
use App\Models\EvaluationTemplate;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReceptionWorkerCasesTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsReceptionUser(): User
    {
        $user = User::factory()->create(['role' => 'reception']);
        $this->actingAs($user);

        return $user;
    }

    private function createCase(array $overrides = []): WorkerCase
    {
        return WorkerCase::create(array_merge([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'أحمد محمد',
            'passport_number' => 'P1234567',
            'ticket_number' => 'T-1001',
            'status' => CaseStatus::reception,
        ], $overrides));
    }

    private function defaultTemplateId(): int
    {
        return (int) EvaluationTemplate::query()->where('name', 'النموذج الافتراضي')->firstOrFail()->id;
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/reception/cases')->assertRedirect('/login');
    }

    public function test_theory_user_cannot_access_the_cases_screen(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'theory']));

        $this->get('/reception/cases')
            ->assertForbidden()
            ->assertSee('غير مصرح لك بالدخول لهذه المحطة');
    }

    public function test_reception_user_sees_the_cases_screen(): void
    {
        $this->actingAsReceptionUser();

        $this->get('/reception/cases')
            ->assertOk()
            ->assertSee('قائمة حالات العمال')
            ->assertSee('اسم العامل')
            ->assertSee('المهنة')
            ->assertSee('رقم الجواز')
            ->assertSee('رقم التذكرة');
    }

    public function test_all_worker_cases_are_listed(): void
    {
        $this->createCase(['full_name' => 'أحمد محمد', 'ticket_number' => 'T-2001']);
        $this->createCase(['full_name' => 'خالد علي', 'ticket_number' => 'T-2002']);

        $this->actingAsReceptionUser();

        $this->get('/reception/cases')
            ->assertSee('أحمد محمد')
            ->assertSee('خالد علي')
            ->assertSee('T-2001')
            ->assertSee('T-2002');
    }

    public function test_reception_user_can_create_a_case_from_the_list(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(WorkerCases::class)
            ->set('fullName', 'محمود علي')
            ->set('occupation', 'فني تكييف وتبريد')
            ->set('evaluationTemplateId', $this->defaultTemplateId())
            ->set('passportNumber', 'P-777')
            ->set('ticketNumber', 'T-3001')
            ->call('create')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'تم إنشاء حالة العامل بنجاح', type: 'success');

        $this->assertDatabaseHas('worker_cases', [
            'full_name' => 'محمود علي',
            'occupation' => 'فني تكييف وتبريد',
            'passport_number' => 'P-777',
            'ticket_number' => 'T-3001',
            'status' => CaseStatus::reception->value,
            'evaluation_template_id' => $this->defaultTemplateId(),
        ]);
    }

    public function test_duplicate_ticket_number_is_rejected_on_create(): void
    {
        $this->actingAsReceptionUser();
        $this->createCase(['ticket_number' => 'T-DUP']);

        Livewire::test(WorkerCases::class)
            ->set('fullName', 'محمد')
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('evaluationTemplateId', $this->defaultTemplateId())
            ->set('passportNumber', 'P-999')
            ->set('ticketNumber', 'T-DUP')
            ->call('create')
            ->assertHasErrors('ticketNumber');

        $this->assertDatabaseCount('worker_cases', 1);
    }

    public function test_empty_fields_are_rejected_on_create(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(WorkerCases::class)
            ->call('create')
            ->assertHasErrors(['fullName', 'occupation', 'passportNumber', 'ticketNumber']);

        $this->assertDatabaseCount('worker_cases', 0);
    }

    public function test_reception_user_can_update_a_case(): void
    {
        $this->actingAsReceptionUser();
        $case = $this->createCase(['full_name' => 'أحمد محمد']);

        $component = Livewire::test(WorkerCases::class)
            ->call('edit', $case->id)
            ->set('fullName', 'أحمد محمود')
            ->set('passportNumber', 'P-UPD')
            ->set('evaluationTemplateId', $this->defaultTemplateId())
            ->call('update')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'تم تحديث حالة العامل بنجاح', type: 'success');

        $this->assertDatabaseHas('worker_cases', [
            'id' => $case->id,
            'full_name' => 'أحمد محمود',
            'passport_number' => 'P-UPD',
        ]);
        $this->assertNull($component->instance()->editingId);
    }

    public function test_duplicate_ticket_number_is_rejected_on_update(): void
    {
        $this->actingAsReceptionUser();
        $case = $this->createCase(['ticket_number' => 'T-4001']);
        $other = $this->createCase(['ticket_number' => 'T-4002']);

        Livewire::test(WorkerCases::class)
            ->call('edit', $case->id)
            ->set('ticketNumber', 'T-4002')
            ->call('update')
            ->assertHasErrors('ticketNumber');

        $this->assertDatabaseHas('worker_cases', ['id' => $case->id, 'ticket_number' => 'T-4001']);
    }

    public function test_cancelling_edit_resets_the_form(): void
    {
        $this->actingAsReceptionUser();
        $case = $this->createCase();

        $component = Livewire::test(WorkerCases::class)
            ->call('edit', $case->id)
            ->call('cancelEdit');

        $this->assertNull($component->instance()->editingId);
        $this->assertSame('', $component->instance()->fullName);
        $this->assertSame('', $component->instance()->ticketNumber);
    }
}

<?php

namespace Tests\Feature;

use App\Actions\CreateWorkerCase;
use App\Enums\CaseStatus;
use App\Livewire\Dashboard;
use App\Models\EvaluationTemplate;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsReceptionUser(): User
    {
        $user = User::factory()->create(['role' => 'reception']);
        $this->actingAs($user);

        return $user;
    }

    private function defaultTemplateId(): int
    {
        return (int) EvaluationTemplate::query()->where('name', 'النموذج الافتراضي')->firstOrFail()->id;
    }

    public function test_dashboard_lists_worker_cases_with_statuses(): void
    {
        $this->actingAsReceptionUser();
        WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'أحمد محمد',
            'passport_number' => 'P1111111',
            'ticket_number' => 'T-DASH-1',
            'status' => CaseStatus::theory,
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('حالات العمال')
            ->assertSee('أحمد محمد')
            ->assertSee('T-DASH-1')
            ->assertSee(CaseStatus::theory->arabicName());
    }

    public function test_reception_user_can_create_a_worker_case_from_dashboard(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(Dashboard::class)
            ->set('fullName', 'محمود علي')
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('evaluationTemplateId', $this->defaultTemplateId())
            ->set('passportNumber', 'P1234567')
            ->set('ticketNumber', 'T-DASH-2')
            ->set('hasTheory', true)
            ->set('hasPractical', true)
            ->call('create')
            ->assertHasNoErrors()
            ->assertSee('تم إنشاء ملف العامل بنجاح');

        $this->assertDatabaseHas('worker_cases', [
            'full_name' => 'محمود علي',
            'occupation' => 'فني صيانة كهربائية',
            'passport_number' => 'P1234567',
            'ticket_number' => 'T-DASH-2',
            'status' => CaseStatus::reception->value,
            'has_theory' => true,
            'has_practical' => true,
            'evaluation_template_id' => $this->defaultTemplateId(),
        ]);
    }

    public function test_dashboard_creation_rejects_missing_required_fields(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(Dashboard::class)
            ->call('create')
            ->assertHasErrors(['fullName', 'occupation', 'passportNumber', 'ticketNumber']);

        $this->assertDatabaseCount('worker_cases', 0);
    }

    public function test_dashboard_creation_requires_a_template_for_practical_cases(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(Dashboard::class)
            ->set('fullName', 'محمود علي')
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('passportNumber', 'P1234567')
            ->set('ticketNumber', 'T-DASH-3')
            ->call('create')
            ->assertHasErrors('evaluationTemplateId');

        $this->assertDatabaseCount('worker_cases', 0);
    }

    public function test_dashboard_creation_rejects_a_worker_without_any_test_station(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(Dashboard::class)
            ->set('fullName', 'محمود علي')
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('passportNumber', 'P1234567')
            ->set('ticketNumber', 'T-DASH-4')
            ->set('hasTheory', false)
            ->set('hasPractical', false)
            ->call('create')
            ->assertHasErrors('hasTheory');

        $this->assertDatabaseCount('worker_cases', 0);
    }

    public function test_dashboard_creation_allows_theory_only_without_an_evaluation_template(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(Dashboard::class)
            ->set('fullName', 'محمود علي')
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('passportNumber', 'P1234567')
            ->set('ticketNumber', 'T-DASH-5')
            ->set('hasTheory', true)
            ->set('hasPractical', false)
            ->call('create')
            ->assertHasNoErrors();

        $case = WorkerCase::query()->firstOrFail();
        $this->assertTrue($case->has_theory);
        $this->assertFalse($case->has_practical);
        $this->assertNull($case->evaluation_template_id);
        $this->assertNull($case->evaluation_template_snapshot);
    }

    public function test_duplicate_ticket_number_is_rejected_on_dashboard(): void
    {
        $this->actingAsReceptionUser();
        WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'أحمد',
            'passport_number' => 'P1111111',
            'ticket_number' => 'T-DUP-DASH',
            'status' => CaseStatus::reception,
        ]);

        Livewire::test(Dashboard::class)
            ->set('fullName', 'محمد')
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('evaluationTemplateId', $this->defaultTemplateId())
            ->set('passportNumber', 'P2222222')
            ->set('ticketNumber', 'T-DUP-DASH')
            ->call('create')
            ->assertHasErrors('ticketNumber');

        $this->assertDatabaseCount('worker_cases', 1);
    }

    public function test_only_reception_users_can_create_worker_cases_from_dashboard(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'theory']));

        Livewire::test(Dashboard::class)
            ->call('create')
            ->assertForbidden();

        $this->assertDatabaseCount('worker_cases', 0);
    }

    public function test_dashboard_only_offers_station_links_for_cases_at_the_users_station(): void
    {
        $this->actingAsReceptionUser();
        $receptionCase = WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'علي سالم',
            'passport_number' => 'P1111111',
            'ticket_number' => 'T-DASH-6',
            'status' => CaseStatus::reception,
        ]);
        WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'خالد سالم',
            'passport_number' => 'P2222222',
            'ticket_number' => 'T-DASH-7',
            'status' => CaseStatus::theory,
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('reception', ['case' => $receptionCase->id]))
            ->assertDontSee(route('theory'));
    }

    public function test_reception_can_edit_a_worker_case_from_dashboard(): void
    {
        $this->actingAsReceptionUser();
        $case = app(CreateWorkerCase::class)->handle(
            'أحمد محمد',
            'فني صيانة كهربائية',
            'P-EDIT',
            'T-EDIT',
            evaluationTemplateId: $this->defaultTemplateId(),
        );

        Livewire::test(Dashboard::class)
            ->assertSee('تعديل')
            ->call('editCase', $case->id)
            ->assertSet('fullName', 'أحمد محمد')
            ->assertSet('passportNumber', 'P-EDIT')
            ->set('fullName', 'أحمد محمود')
            ->set('ticketNumber', 'T-EDIT-NEW')
            ->call('updateCase')
            ->assertHasNoErrors()
            ->assertSee('تم تحديث ملف العامل بنجاح')
            ->assertSet('editingId', null);

        $this->assertDatabaseHas('worker_cases', [
            'id' => $case->id,
            'full_name' => 'أحمد محمود',
            'ticket_number' => 'T-EDIT-NEW',
            'evaluation_template_id' => $this->defaultTemplateId(),
        ]);
    }

    public function test_dashboard_edit_rejects_duplicate_ticket_numbers(): void
    {
        $this->actingAsReceptionUser();
        $case = app(CreateWorkerCase::class)->handle(
            'أحمد محمد', 'فني صيانة كهربائية', 'P-EDIT', 'T-EDIT',
            evaluationTemplateId: $this->defaultTemplateId(),
        );
        WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'عامل آخر',
            'passport_number' => 'P-OTHER',
            'ticket_number' => 'T-OTHER',
            'status' => CaseStatus::reception,
        ]);

        Livewire::test(Dashboard::class)
            ->call('editCase', $case->id)
            ->set('ticketNumber', 'T-OTHER')
            ->call('updateCase')
            ->assertHasErrors('ticketNumber');

        $this->assertDatabaseHas('worker_cases', ['id' => $case->id, 'ticket_number' => 'T-EDIT']);
    }

    public function test_dashboard_edit_preserves_occupation_and_template_after_reception(): void
    {
        $this->actingAsReceptionUser();
        $case = app(CreateWorkerCase::class)->handle(
            'أحمد محمد', 'فني صيانة كهربائية', 'P-EDIT', 'T-EDIT',
            evaluationTemplateId: $this->defaultTemplateId(),
        );
        $case->update(['status' => CaseStatus::theory]);

        Livewire::test(Dashboard::class)
            ->call('editCase', $case->id)
            ->assertSee('تم قفل المهنة ونموذج التقييم بعد مغادرة الاستقبال.')
            ->set('occupation', 'فني تكييف وتبريد')
            ->set('fullName', 'أحمد محمود')
            ->call('updateCase')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('worker_cases', [
            'id' => $case->id,
            'full_name' => 'أحمد محمود',
            'occupation' => 'فني صيانة كهربائية',
            'evaluation_template_id' => $this->defaultTemplateId(),
        ]);
    }

    public function test_other_roles_cannot_edit_worker_cases_from_dashboard(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'theory']));
        $case = WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'أحمد محمد',
            'passport_number' => 'P-EDIT',
            'ticket_number' => 'T-EDIT',
            'status' => CaseStatus::theory,
        ]);

        Livewire::test(Dashboard::class)
            ->assertDontSee('wire:click="editCase('.$case->id.')"', false)
            ->call('editCase', $case->id)
            ->assertForbidden();

        Livewire::test(Dashboard::class)->call('updateCase')->assertForbidden();
        $this->assertDatabaseHas('worker_cases', ['id' => $case->id, 'full_name' => 'أحمد محمد']);
    }

    public function test_cancel_edit_clears_the_form_and_restores_creation(): void
    {
        $this->actingAsReceptionUser();
        $case = app(CreateWorkerCase::class)->handle(
            'أحمد محمد', 'فني صيانة كهربائية', 'P-EDIT', 'T-EDIT',
            evaluationTemplateId: $this->defaultTemplateId(),
        );

        Livewire::test(Dashboard::class)
            ->call('editCase', $case->id)
            ->set('fullName', '')
            ->call('updateCase')
            ->assertHasErrors('fullName')
            ->call('cancelEdit')
            ->assertHasNoErrors()
            ->assertSet('editingId', null)
            ->assertSet('fullName', '')
            ->assertSet('ticketNumber', '')
            ->assertSee('إنشاء الملف');
    }

    public function test_cannot_create_a_case_while_editing(): void
    {
        $this->actingAsReceptionUser();
        $case = app(CreateWorkerCase::class)->handle(
            'أحمد محمد', 'فني صيانة كهربائية', 'P-EDIT', 'T-EDIT',
            evaluationTemplateId: $this->defaultTemplateId(),
        );

        Livewire::test(Dashboard::class)
            ->call('editCase', $case->id)
            ->set('passportNumber', 'P-NEW')
            ->set('ticketNumber', 'T-NEW')
            ->call('create')
            ->assertStatus(409);

        $this->assertDatabaseMissing('worker_cases', ['ticket_number' => 'T-NEW']);
    }

    public function test_admin_can_create_edit_and_open_stations_for_any_case(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $theoryCase = WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'أحمد محمد',
            'passport_number' => 'P-ADM-1',
            'ticket_number' => 'T-ADM-1',
            'status' => CaseStatus::theory,
        ]);

        Livewire::test(Dashboard::class)
            ->set('fullName', 'سعيد علي')
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('passportNumber', 'P-ADM-2')
            ->set('ticketNumber', 'T-ADM-2')
            ->set('hasPractical', false)
            ->call('create')
            ->assertHasNoErrors()
            ->call('editCase', $theoryCase->id)
            ->set('fullName', 'أحمد المعدل')
            ->call('updateCase')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('worker_cases', ['ticket_number' => 'T-ADM-2']);
        $this->assertDatabaseHas('worker_cases', ['id' => $theoryCase->id, 'full_name' => 'أحمد المعدل']);

        $this->get(route('dashboard'))->assertOk()->assertSee(route('theory'));
        $this->get(route('reception'))->assertOk();
        $this->get(route('review'))->assertOk();
    }
}

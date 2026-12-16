<?php

namespace Tests\Feature;

use App\Actions\CreateWorkerCase;
use App\Enums\CaseStatus;
use App\Livewire\Reception\DashboardCases;
use App\Models\Branch;
use App\Models\Profession;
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

    private function hqBranchId(): int
    {
        return (int) Branch::query()->where('name', 'المقر الرئيسي')->value('id');
    }

    private function createCase(string $fullName, string $passport, string $ticket): WorkerCase
    {
        return app(CreateWorkerCase::class)->handle($fullName, $this->hqBranchId(), 'فني صيانة كهربائية', $passport, $ticket);
    }

    public function test_dashboard_lists_worker_cases_with_statuses(): void
    {
        $this->actingAsReceptionUser();
        WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'أحمد محمد',
            'passport_number' => 'P1111111',
            'ticket_number' => 'T-DASH-1',
            'status' => CaseStatus::reception,
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('حالات العمال')
            ->assertSee('أحمد محمد')
            ->assertSee('T-DASH-1')
            ->assertSee(CaseStatus::reception->arabicName());
    }

    public function test_non_reception_cases_are_not_listed_in_main_table(): void
    {
        $this->actingAsReceptionUser();
        WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'خالد فهد',
            'passport_number' => 'P2222222',
            'ticket_number' => 'T-DASH-3',
            'status' => CaseStatus::theory,
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('حالات العمال')
            ->assertDontSee('خالد فهد')
            ->assertDontSee('T-DASH-3');
    }

    public function test_reception_user_can_create_a_worker_case_from_dashboard(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(DashboardCases::class)
            ->set('fullName', 'محمود علي')
            ->set('branchId', $this->hqBranchId())
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('passportNumber', 'P1234567')
            ->set('ticketNumber', 'T-DASH-2')
            ->call('create')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'تم إنشاء حالة العامل بنجاح', type: 'success');

        $this->assertDatabaseHas('worker_cases', [
            'full_name' => 'محمود علي',
            'occupation' => 'فني صيانة كهربائية',
            'passport_number' => 'P1234567',
            'ticket_number' => 'T-DASH-2',
            'status' => CaseStatus::reception->value,
            'has_theory' => true,
            'has_practical' => true,
            'evaluation_template_id' => null,
        ]);
    }

    public function test_dashboard_creation_rejects_missing_required_fields(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(DashboardCases::class)
            ->call('create')
            ->assertHasErrors(['fullName', 'branchId', 'occupation', 'passportNumber', 'ticketNumber']);

        $this->assertDatabaseCount('worker_cases', 0);
    }

    public function test_dashboard_creation_defers_template_selection_to_practical_station(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(DashboardCases::class)
            ->set('fullName', 'محمود علي')
            ->set('branchId', $this->hqBranchId())
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('passportNumber', 'P1234567')
            ->set('ticketNumber', 'T-DASH-3')
            ->call('create')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('worker_cases', ['ticket_number' => 'T-DASH-3', 'evaluation_template_id' => null]);
    }

    public function test_dashboard_creation_rejects_a_worker_without_any_test_station(): void
    {
        $this->actingAsReceptionUser();

        $branchId = $this->hqBranchId();
        Profession::factory()
            ->branch($branchId)
            ->create([
                'name' => 'مهنة بدون محطات',
                'requires_theory' => false,
                'requires_practical' => false,
            ]);

        Livewire::test(DashboardCases::class)
            ->set('fullName', 'محمود علي')
            ->set('branchId', $branchId)
            ->set('occupation', 'مهنة بدون محطات')
            ->set('passportNumber', 'P1234567')
            ->set('ticketNumber', 'T-DASH-4')
            ->call('create')
            ->assertHasErrors();

        $this->assertDatabaseCount('worker_cases', 0);
    }

    public function test_dashboard_creation_allows_theory_only_without_an_evaluation_template(): void
    {
        $this->actingAsReceptionUser();

        $branchId = $this->hqBranchId();
        Profession::factory()
            ->branch($branchId)
            ->create([
                'name' => 'فني نظري فقط',
                'requires_theory' => true,
                'requires_practical' => false,
            ]);

        Livewire::test(DashboardCases::class)
            ->set('fullName', 'محمود علي')
            ->set('branchId', $branchId)
            ->set('occupation', 'فني نظري فقط')
            ->set('passportNumber', 'P1234567')
            ->set('ticketNumber', 'T-DASH-5')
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

        Livewire::test(DashboardCases::class)
            ->set('fullName', 'محمد')
            ->set('branchId', $this->hqBranchId())
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('passportNumber', 'P2222222')
            ->set('ticketNumber', 'T-DUP-DASH')
            ->call('create')
            ->assertHasErrors('ticketNumber');

        $this->assertDatabaseCount('worker_cases', 1);
    }

    public function test_only_reception_users_can_create_worker_cases_from_dashboard(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'theory']));

        Livewire::test(DashboardCases::class)->assertForbidden();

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
        $theoryCase = WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'خالد سالم',
            'passport_number' => 'P2222222',
            'ticket_number' => 'T-DASH-7',
            'status' => CaseStatus::theory,
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('wire:click="selectCase('.$receptionCase->id.')"', escape: false)
            ->assertDontSee('wire:click="selectCase('.$theoryCase->id.')"', escape: false);
    }

    public function test_reception_can_edit_a_worker_case_from_dashboard(): void
    {
        $this->actingAsReceptionUser();
        $case = $this->createCase('أحمد محمد', 'P-EDIT', 'T-EDIT');

        Livewire::test(DashboardCases::class)
            ->assertSee('تعديل')
            ->call('edit', $case->id)
            ->assertSet('fullName', 'أحمد محمد')
            ->assertSet('passportNumber', 'P-EDIT')
            ->set('fullName', 'أحمد محمود')
            ->set('ticketNumber', 'T-EDIT-NEW')
            ->call('update')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'تم تحديث حالة العامل بنجاح', type: 'success')
            ->assertSet('editingId', null);

        $this->assertDatabaseHas('worker_cases', [
            'id' => $case->id,
            'full_name' => 'أحمد محمود',
            'ticket_number' => 'T-EDIT-NEW',
            'evaluation_template_id' => null,
        ]);
    }

    public function test_dashboard_edit_rejects_duplicate_ticket_numbers(): void
    {
        $this->actingAsReceptionUser();
        $case = $this->createCase('أحمد محمد', 'P-EDIT', 'T-EDIT');
        WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'عامل آخر',
            'passport_number' => 'P-OTHER',
            'ticket_number' => 'T-OTHER',
            'status' => CaseStatus::reception,
        ]);

        Livewire::test(DashboardCases::class)
            ->call('edit', $case->id)
            ->set('ticketNumber', 'T-OTHER')
            ->call('update')
            ->assertHasErrors('ticketNumber');

        $this->assertDatabaseHas('worker_cases', ['id' => $case->id, 'ticket_number' => 'T-EDIT']);
    }

    public function test_dashboard_edit_preserves_occupation_and_template_after_practical(): void
    {
        $this->actingAsReceptionUser();
        $case = $this->createCase('أحمد محمد', 'P-EDIT', 'T-EDIT');
        $case->update(['status' => CaseStatus::review]);

        Livewire::test(DashboardCases::class)
            ->call('edit', $case->id)
            ->set('occupation', 'فني تكييف وتبريد')
            ->set('fullName', 'أحمد محمود')
            ->call('update')
            ->assertHasErrors(['occupation']);

        $this->assertDatabaseHas('worker_cases', [
            'id' => $case->id,
            'full_name' => 'أحمد محمد',
            'occupation' => 'فني صيانة كهربائية',
            'evaluation_template_id' => null,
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

        Livewire::test(DashboardCases::class)->assertForbidden();
        $this->assertDatabaseHas('worker_cases', ['id' => $case->id, 'full_name' => 'أحمد محمد']);
    }

    public function test_cancel_edit_clears_the_form_and_restores_creation(): void
    {
        $this->actingAsReceptionUser();
        $case = $this->createCase('أحمد محمد', 'P-EDIT', 'T-EDIT');

        Livewire::test(DashboardCases::class)
            ->call('edit', $case->id)
            ->set('fullName', '')
            ->call('update')
            ->assertHasErrors('fullName')
            ->call('cancelEdit')
            ->assertHasNoErrors()
            ->assertSet('editingId', null)
            ->assertSet('fullName', '')
            ->assertSet('ticketNumber', '')
            ->assertSee('إنشاء ملف عامل جديد');
    }

    public function test_cannot_create_a_case_while_editing(): void
    {
        $this->actingAsReceptionUser();
        $case = $this->createCase('أحمد محمد', 'P-EDIT', 'T-EDIT');

        Livewire::test(DashboardCases::class)
            ->call('edit', $case->id)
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

        Livewire::test(DashboardCases::class)
            ->set('fullName', 'سعيد علي')
            ->set('branchId', $this->hqBranchId())
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('passportNumber', 'P-ADM-2')
            ->set('ticketNumber', 'T-ADM-2')
            ->call('create')
            ->assertHasNoErrors()
            ->call('edit', $theoryCase->id)
            ->set('fullName', 'أحمد المعدل')
            ->call('update')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('worker_cases', ['ticket_number' => 'T-ADM-2']);
        $this->assertDatabaseHas('worker_cases', ['id' => $theoryCase->id, 'full_name' => 'أحمد المعدل']);

        $this->get(route('dashboard'))->assertOk()->assertSee(route('theory'));
        $this->get(route('review'))->assertOk();
    }
}

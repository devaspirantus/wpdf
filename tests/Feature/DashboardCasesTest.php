<?php

namespace Tests\Feature;

use App\Actions\ReturnCase;
use App\Actions\StoreCaseDocument;
use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Livewire\Reception\DashboardCases;
use App\Models\Branch;
use App\Models\LabType;
use App\Models\Profession;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkerCase;
use App\Queries\PendingReceptionCases;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardCasesTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsReceptionUser(): User
    {
        $user = User::factory()->create(['role' => 'reception']);
        $this->actingAs($user);

        return $user;
    }

    private function actingAsReceptionUserWithBranch(): User
    {
        $user = User::factory()->create(['role' => 'reception', 'branch_id' => $this->hqBranchId()]);
        $this->actingAs($user);

        return $user;
    }

    private function hqBranchId(): int
    {
        return (int) Branch::query()->where('name', 'المقر الرئيسي')->value('id');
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

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_theory_user_does_not_see_reception_component(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'theory']));

        $this->get('/dashboard')
            ->assertOk()
            ->assertDontSee('إنشاء ملف عامل جديد')
            ->assertDontSee('إنشاء الحالة');
    }

    public function test_practical_user_does_not_see_reception_component(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'practical']));

        $this->get('/dashboard')
            ->assertOk()
            ->assertDontSee('إنشاء ملف عامل جديد')
            ->assertDontSee('إنشاء الحالة');
    }

    public function test_reception_user_sees_reception_component_on_dashboard(): void
    {
        $this->actingAsReceptionUser();

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('إنشاء ملف عامل جديد')
            ->assertSee('حالات العمال')
            ->assertSee('اسم العامل')
            ->assertSee('المهنة')
            ->assertSee('رقم الجواز')
            ->assertSee('رقم التذكرة');
    }

    public function test_reception_cases_are_limited_to_one_page(): void
    {
        $this->actingAsReceptionUser();

        for ($index = 1; $index <= 26; $index++) {
            $this->createCase([
                'ticket_number' => sprintf('PAGED-C-%02d', $index),
                'passport_number' => sprintf('PAGED-CP-%02d', $index),
            ]);
        }

        Livewire::test(DashboardCases::class)
            ->assertViewHas('cases', fn ($cases) => $cases->count() === 25 && $cases->total() === 26);
    }

    public function test_other_station_roles_cannot_access_the_reception_component(): void
    {
        foreach (['theory', 'practical', 'review'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));

            Livewire::test(DashboardCases::class)->assertForbidden();
        }
    }

    public function test_reception_access_is_checked_on_subsequent_requests(): void
    {
        $this->actingAsReceptionUser();
        $component = Livewire::test(DashboardCases::class);
        $this->actingAs(User::factory()->create(['role' => 'theory']));

        $component->call('create')->assertForbidden();
    }

    public function test_reception_cannot_open_a_case_assigned_to_another_station(): void
    {
        $this->actingAsReceptionUser();
        $case = $this->createCase(['status' => CaseStatus::theory]);

        Livewire::test(DashboardCases::class)
            ->call('selectCase', $case->id)
            ->assertSet('case', null);
    }

    public function test_admin_dashboard_includes_station_queues(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('حالات العمال')
            ->assertSee('طلبات المعمل النظري')
            ->assertSee('طلبات المعمل العملي')
            ->assertSee(route('review'));
    }

    public function test_creating_a_case_is_blocked_while_editing(): void
    {
        $this->actingAsReceptionUser();
        $case = $this->createCase();

        Livewire::test(DashboardCases::class)
            ->call('edit', $case->id)
            ->call('create')
            ->assertStatus(409);

        $this->assertDatabaseCount('worker_cases', 1);
    }

    public function test_reception_user_can_create_a_case_from_dashboard(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(DashboardCases::class)
            ->set('fullName', 'محمود علي')
            ->set('branchId', $this->hqBranchId())
            ->set('occupation', 'فني تكييف وتبريد')
            ->set('passportNumber', 'P-777')
            ->set('ticketNumber', 'T-5001')
            ->call('create')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'تم إنشاء حالة العامل بنجاح', type: 'success');

        $this->assertDatabaseHas('worker_cases', [
            'full_name' => 'محمود علي',
            'occupation' => 'فني تكييف وتبريد',
            'passport_number' => 'P-777',
            'ticket_number' => 'T-5001',
            'status' => CaseStatus::reception->value,
            'has_practical' => true,
            'evaluation_template_id' => null,
        ]);
    }

    public function test_optional_worker_details_are_saved_on_create(): void
    {
        $this->actingAsReceptionUser();
        $labType = LabType::factory()->create();
        $project = Project::factory()->create();

        Livewire::test(DashboardCases::class)
            ->set('fullName', 'محمود علي')
            ->set('branchId', $this->hqBranchId())
            ->set('occupation', 'فني تكييف وتبريد')
            ->set('passportNumber', 'P-778')
            ->set('ticketNumber', 'T-5002')
            ->set('countryIdNumber', '100200300400')
            ->set('hasParticipation', true)
            ->set('labTypeId', $labType->id)
            ->set('previousResidencyNumber', '990123456')
            ->set('projectId', $project->id)
            ->call('create')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('worker_cases', [
            'ticket_number' => 'T-5002',
            'country_id_number' => 100200300400,
            'has_participation' => true,
            'lab_type_id' => $labType->id,
            'previous_residency_number' => 990123456,
            'project_id' => $project->id,
        ]);
    }

    public function test_worker_details_are_optional_on_create(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(DashboardCases::class)
            ->set('fullName', 'محمود علي')
            ->set('branchId', $this->hqBranchId())
            ->set('occupation', 'فني تكييف وتبريد')
            ->set('passportNumber', 'P-779')
            ->set('ticketNumber', 'T-5003')
            ->call('create')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('worker_cases', [
            'ticket_number' => 'T-5003',
            'country_id_number' => null,
            'previous_residency_number' => null,
            'has_participation' => null,
            'lab_type_id' => null,
            'project_id' => null,
        ]);
    }

    public function test_previous_residency_number_field_is_hidden_until_participation_is_yes(): void
    {
        $this->actingAsReceptionUser();

        $component = Livewire::test(DashboardCases::class);
        $component->assertDontSee('رقم الإقامة السابقة');

        // The reveal condition is server-driven, so the select must commit on
        // change (live binding). A plain wire:model defers the update to
        // submit and the field would never appear while typing.
        $component->assertSee('wire:model.live="hasParticipation"', false);
        $component->assertDontSee('wire:model="hasParticipation"', false);

        $component->set('hasParticipation', true);
        $component->assertSee('رقم الإقامة السابقة');

        $component->set('previousResidencyNumber', '123456');
        $this->assertSame('123456', $component->previousResidencyNumber);

        $component->set('hasParticipation', false);
        $this->assertNull($component->previousResidencyNumber);
        $component->assertDontSee('رقم الإقامة السابقة');
    }

    public function test_non_numeric_worker_detail_is_rejected_on_create(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(DashboardCases::class)
            ->set('fullName', 'محمود علي')
            ->set('branchId', $this->hqBranchId())
            ->set('occupation', 'فني تكييف وتبريد')
            ->set('passportNumber', 'P-780')
            ->set('ticketNumber', 'T-5004')
            ->set('countryIdNumber', 'abc')
            ->call('create')
            ->assertHasErrors('countryIdNumber');

        $this->assertDatabaseCount('worker_cases', 0);
    }

    public function test_worker_details_are_updated_on_edit(): void
    {
        $this->actingAsReceptionUser();
        $labType = LabType::factory()->create();
        $project = Project::factory()->create();
        $case = $this->createCase(['ticket_number' => 'T-5100']);

        Livewire::test(DashboardCases::class)
            ->call('edit', $case->id)
            ->set('countryIdNumber', '111222333')
            ->set('hasParticipation', false)
            ->set('labTypeId', $labType->id)
            ->set('projectId', $project->id)
            ->call('update')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('worker_cases', [
            'id' => $case->id,
            'country_id_number' => 111222333,
            'has_participation' => false,
            'lab_type_id' => $labType->id,
            'project_id' => $project->id,
        ]);
    }

    public function test_ticket_number_cannot_be_changed_to_path_traversal_on_edit(): void
    {
        $this->actingAsReceptionUser();
        $case = $this->createCase(['ticket_number' => 'T-5101']);

        foreach (['../escape', 'T-5101.pdf', 'T 5101'] as $malicious) {
            Livewire::test(DashboardCases::class)
                ->call('edit', $case->id)
                ->set('ticketNumber', $malicious)
                ->call('update')
                ->assertHasErrors('ticketNumber');
        }

        $this->assertSame('T-5101', $case->fresh()->ticket_number);
    }

    public function test_edited_worker_details_are_cleared_when_blanks_submitted(): void
    {
        $this->actingAsReceptionUser();
        $labType = LabType::factory()->create();
        $project = Project::factory()->create();
        $case = $this->createCase([
            'ticket_number' => 'T-5101',
            'lab_type_id' => $labType->id,
            'project_id' => $project->id,
        ]);

        Livewire::test(DashboardCases::class)
            ->call('edit', $case->id)
            ->set('labTypeId', '')
            ->set('projectId', '')
            ->call('update')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('worker_cases', [
            'id' => $case->id,
            'lab_type_id' => null,
            'project_id' => null,
        ]);
    }

    public function test_duplicate_ticket_number_is_rejected_on_dashboard_create(): void
    {
        $this->actingAsReceptionUser();
        $this->createCase(['ticket_number' => 'T-DUP']);

        Livewire::test(DashboardCases::class)
            ->set('fullName', 'محمد')
            ->set('branchId', $this->hqBranchId())
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('passportNumber', 'P-999')
            ->set('ticketNumber', 'T-DUP')
            ->call('create')
            ->assertHasErrors('ticketNumber');

        $this->assertDatabaseCount('worker_cases', 1);
    }

    public function test_ticket_number_with_path_traversal_or_special_chars_is_rejected(): void
    {
        $this->actingAsReceptionUser();

        foreach (['../escape', 'T-001.pdf', 'T 001', 'T@!001', "T'001"] as $malicious) {
            Livewire::test(DashboardCases::class)
                ->set('fullName', 'محمد')
                ->set('branchId', $this->hqBranchId())
                ->set('occupation', 'فني صيانة كهربائية')
                ->set('passportNumber', 'P-SAFE-1')
                ->set('ticketNumber', $malicious)
                ->call('create')
                ->assertHasErrors('ticketNumber');
        }

        $this->assertDatabaseCount('worker_cases', 0);

        // A well-formed ticket number still passes.
        Livewire::test(DashboardCases::class)
            ->set('fullName', 'محمد')
            ->set('branchId', $this->hqBranchId())
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('passportNumber', 'P-SAFE-2')
            ->set('ticketNumber', 'T-777')
            ->call('create')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('worker_cases', [
            'ticket_number' => 'T-777',
        ]);
    }

    public function test_empty_fields_are_rejected_on_dashboard_create(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(DashboardCases::class)
            ->call('create')
            ->assertHasErrors(['fullName', 'branchId', 'occupation', 'passportNumber', 'ticketNumber']);

        $this->assertDatabaseCount('worker_cases', 0);
    }

    public function test_user_with_branch_creates_case_in_their_branch_regardless_of_selection(): void
    {
        $otherBranch = Branch::factory()->create();
        $this->actingAsReceptionUserWithBranch();

        Livewire::test(DashboardCases::class)
            ->set('fullName', 'سالم أحمد')
            ->set('branchId', $otherBranch->id)
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('passportNumber', 'P-BR-1')
            ->set('ticketNumber', 'T-BR-1')
            ->call('create')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'تم إنشاء حالة العامل بنجاح', type: 'success');

        $this->assertDatabaseHas('worker_cases', [
            'ticket_number' => 'T-BR-1',
            'branch_id' => $this->hqBranchId(),
        ]);
    }

    public function test_user_with_branch_sees_locked_branch_field(): void
    {
        $this->actingAsReceptionUserWithBranch();

        Livewire::test(DashboardCases::class)
            ->assertSee('الفرع محدد تلقائيا حسب حسابك ولا يمكن تغييره')
            ->assertDontSee('اختر الفرع');
    }

    public function test_user_without_branch_sees_branch_dropdown(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(DashboardCases::class)
            ->assertSee('اختر الفرع')
            ->assertDontSee('الفرع محدد تلقائيا حسب حسابك');
    }

    public function test_user_with_branch_does_not_need_to_choose_a_branch(): void
    {
        $this->actingAsReceptionUserWithBranch();

        Livewire::test(DashboardCases::class)
            ->call('create')
            ->assertHasErrors(['fullName', 'occupation', 'passportNumber', 'ticketNumber'])
            ->assertHasNoErrors('branchId');
    }

    public function test_dashboard_search_filters_cases(): void
    {
        $this->actingAsReceptionUser();
        $this->createCase(['full_name' => 'أحمد محمد', 'ticket_number' => 'T-6001']);
        $this->createCase(['full_name' => 'خالد علي', 'ticket_number' => 'T-6002']);

        Livewire::test(DashboardCases::class)
            ->set('search', 'أحمد')
            ->assertSee('أحمد محمد')
            ->assertDontSee('خالد علي');

        Livewire::test(DashboardCases::class)
            ->set('search', 'T-6002')
            ->assertSee('خالد علي')
            ->assertDontSee('أحمد محمد');
    }

    public function test_dashboard_shows_empty_message_when_no_cases(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(DashboardCases::class)
            ->assertSee('لا توجد حالات عمال حاليًا.');
    }

    public function test_has_practical_flag_is_respected_on_create(): void
    {
        $this->actingAsReceptionUser();

        $branchId = $this->hqBranchId();
        Profession::factory()
            ->branch($branchId)
            ->create([
                'name' => 'مهنة نظري فقط',
                'requires_theory' => true,
                'requires_practical' => false,
            ]);

        Livewire::test(DashboardCases::class)
            ->set('fullName', 'سالم فهد')
            ->set('branchId', $branchId)
            ->set('occupation', 'مهنة نظري فقط')
            ->set('passportNumber', 'P-888')
            ->set('ticketNumber', 'T-7001')
            ->call('create')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('worker_cases', [
            'full_name' => 'سالم فهد',
            'has_practical' => false,
        ]);
    }

    private function actingAsReviewUser(): User
    {
        $user = User::factory()->create(['role' => 'review']);
        $this->actingAs($user);

        return $user;
    }

    private function storeReceptionDocuments(WorkerCase $case, User $user): void
    {
        $store = app(StoreCaseDocument::class);

        $store->handle($case, Station::reception, 'worker_photo', UploadedFile::fake()->image('worker.png'), $user->id);
        $store->handle($case, Station::reception, 'passport', UploadedFile::fake()->image('passport.png'), $user->id);
        $store->handle($case, Station::reception, 'ticket', UploadedFile::fake()->image('ticket.png'), $user->id);
    }

    public function test_resubmit_moves_case_to_review_when_reception_documents_complete(): void
    {
        $user = $this->actingAsReviewUser();
        $case = $this->createCase(['status' => CaseStatus::review]);
        $this->storeReceptionDocuments($case, $user);

        app(ReturnCase::class)->handle($case->fresh(), Station::reception, 'ملاحظة الإرجاع', $user->id);

        $this->assertEquals(CaseStatus::returned, $case->fresh()->status);

        $this->storeReceptionDocuments($case->fresh(), $user);

        $this->actingAsReceptionUser();
        Livewire::test(DashboardCases::class)
            ->call('selectCase', $case->id)
            ->call('resubmit')
            ->assertSet('isReturned', false)
            ->assertSet('advancedTo', true);

        $this->assertEquals(CaseStatus::review, $case->fresh()->status);
    }

    public function test_resubmit_reports_missing_documents_when_reception_incomplete(): void
    {
        $user = $this->actingAsReviewUser();
        $case = $this->createCase(['status' => CaseStatus::review]);
        $this->storeReceptionDocuments($case, $user);

        app(ReturnCase::class)->handle($case->fresh(), Station::reception, 'ملاحظة الإرجاع', $user->id);

        $this->actingAsReceptionUser();
        Livewire::test(DashboardCases::class)
            ->call('selectCase', $case->id)
            ->call('resubmit')
            ->assertSet('advanceError', 'لا يمكن الإرجاع للمراجعة قبل اكتمال مستندات الاستقبال')
            ->assertSet('missingRequirements', fn (array $missing): bool => count($missing) === 3)
            ->assertSet('isReturned', true);

        $this->assertEquals(CaseStatus::returned, $case->fresh()->status);
    }

    public function test_select_case_flags_returned_case_with_return_note(): void
    {
        $user = $this->actingAsReviewUser();
        $case = $this->createCase(['status' => CaseStatus::review]);
        $this->storeReceptionDocuments($case, $user);

        app(ReturnCase::class)->handle($case->fresh(), Station::reception, 'صورة الجواز غير واضحة', $user->id);

        $this->actingAsReceptionUser();
        Livewire::test(DashboardCases::class)
            ->call('selectCase', $case->id)
            ->assertSet('isReturned', true)
            ->assertSet('returnNote', 'صورة الجواز غير واضحة');
    }

    public function test_advance_sets_advanced_to_flag_when_station_complete(): void
    {
        $user = $this->actingAsReceptionUser();
        $case = $this->createCase();
        $this->storeReceptionDocuments($case, $user);

        Livewire::test(DashboardCases::class)
            ->call('selectCase', $case->id)
            ->call('advance')
            ->assertSet('advancedTo', true)
            ->assertSet('advanceError', null);

        $this->assertEquals(CaseStatus::theory, $case->fresh()->status);
    }

    public function test_advance_reports_missing_documents_when_station_incomplete(): void
    {
        $this->actingAsReceptionUser();
        $case = $this->createCase();

        Livewire::test(DashboardCases::class)
            ->call('selectCase', $case->id)
            ->call('advance')
            ->assertSet('advanceError', fn (?string $error): bool => str($error)->contains('غير مكتملة'))
            ->assertSet('missingRequirements', fn (array $missing): bool => count($missing) === 3);

        $this->assertEquals(CaseStatus::reception, $case->fresh()->status);
    }

    public function test_pending_reception_cases_search_filters_only_returned_reception_cases(): void
    {
        $user = $this->actingAsReviewUser();

        $ahmed = $this->createCase([
            'full_name' => 'أحمد يوسف',
            'ticket_number' => 'T-8101',
            'passport_number' => 'P-8101',
            'status' => CaseStatus::review,
        ]);
        $khaled = $this->createCase([
            'full_name' => 'خالد إبراهيم',
            'ticket_number' => 'T-8102',
            'passport_number' => 'P-8102',
            'status' => CaseStatus::review,
        ]);
        $this->createCase([
            'full_name' => 'علي قاسم',
            'ticket_number' => 'T-8103',
            'passport_number' => 'P-8103',
        ]);

        app(ReturnCase::class)->handle($ahmed, Station::reception, 'ملاحظة', $user->id);
        app(ReturnCase::class)->handle($khaled, Station::reception, 'ملاحظة', $user->id);

        $byName = PendingReceptionCases::collection('أحمد');
        $this->assertCount(1, $byName);
        $this->assertTrue($byName->first()->is($ahmed));

        $byTicket = PendingReceptionCases::collection('T-8102');
        $this->assertCount(1, $byTicket);
        $this->assertTrue($byTicket->first()->is($khaled));

        $this->assertCount(2, PendingReceptionCases::collection());
    }

    public function test_fill_ticket_number_fills_all_fields_from_existing_case(): void
    {
        $this->actingAsReceptionUser();
        $case = $this->createCase();

        Livewire::test(DashboardCases::class)
            ->call('fillTicketNumber', 'T-1001')
            ->assertDispatched('toast')
            ->assertSet('fullName', 'أحمد محمد')
            ->assertSet('passportNumber', 'P1234567')
            ->assertSet('occupation', 'فني صيانة كهربائية')
            ->assertSet('ticketNumber', 'T-1001')
            ->assertSet('canChangeOccupation', true);
    }

    public function test_fill_ticket_number_reports_error_when_case_not_found(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(DashboardCases::class)
            ->call('fillTicketNumber', 'T-404')
            ->assertDispatched('toast', message: 'لم يتم العثور على حالة برقم التذكرة: T-404', type: 'error')
            ->assertSet('ticketNumber', '');
    }

    public function test_photo_retaking_marks_the_photo_as_in_progress_and_clears_on_discard(): void
    {
        $user = $this->actingAsReceptionUser();
        $case = $this->createCase();

        app(StoreCaseDocument::class)->handle(
            $case,
            Station::reception,
            'worker_photo',
            UploadedFile::fake()->image('worker.png'),
            $user->id,
        );

        Livewire::test(DashboardCases::class)
            ->call('selectCase', $case->id)
            ->assertSet('retakingPhotoTypes', [])
            ->dispatch('case-photo-retaking', caseId: $case->id, type: 'worker_photo', isRetaking: true)
            ->assertSet('retakingPhotoTypes', ['worker_photo'])
            ->assertViewHas('photoRetakingLabels', ['صورة العامل'])
            ->dispatch('case-photo-retaking', caseId: $case->id, type: 'worker_photo', isRetaking: false)
            ->assertSet('retakingPhotoTypes', [])
            ->assertViewHas('photoRetakingLabels', []);
    }

    public function test_photo_retaking_for_another_case_is_ignored(): void
    {
        $user = $this->actingAsReceptionUser();
        $case = $this->createCase();
        $otherCase = $this->createCase(['ticket_number' => 'T-2002', 'passport_number' => 'P-2002']);

        app(StoreCaseDocument::class)->handle(
            $case,
            Station::reception,
            'worker_photo',
            UploadedFile::fake()->image('worker.png'),
            $user->id,
        );

        Livewire::test(DashboardCases::class)
            ->call('selectCase', $case->id)
            ->dispatch('case-photo-retaking', caseId: $otherCase->id, type: 'worker_photo', isRetaking: true)
            ->assertSet('retakingPhotoTypes', []);
    }
}

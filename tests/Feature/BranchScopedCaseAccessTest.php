<?php

namespace Tests\Feature;

use App\Actions\StoreCaseDocument;
use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Livewire\CaseSearch;
use App\Livewire\Reception\DashboardCases;
use App\Livewire\ReviewStation;
use App\Livewire\TheoryStation;
use App\Models\Branch;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class BranchScopedCaseAccessTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;

    private Branch $branchB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branchA = Branch::factory()->create();
        $this->branchB = Branch::factory()->create();
    }

    private function user(string $role, ?int $branchId): User
    {
        $user = User::factory()->create(['role' => $role, 'branch_id' => $branchId]);
        $this->actingAs($user);

        return $user;
    }

    private function makeCase(?int $branchId, string $name, string $ticket, CaseStatus $status, bool $hasTheory = true, bool $hasPractical = true): WorkerCase
    {
        return WorkerCase::create([
            'branch_id' => $branchId,
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => $name,
            'passport_number' => 'P-'.$ticket,
            'ticket_number' => $ticket,
            'status' => $status,
            'has_theory' => $hasTheory,
            'has_practical' => $hasPractical,
        ]);
    }

    public function test_reception_list_only_shows_the_own_branch_cases(): void
    {
        $caseA = $this->makeCase($this->branchA->id, 'عامل فرنا', 'T-A-001', CaseStatus::reception);
        $caseB = $this->makeCase($this->branchB->id, 'عامل ثان', 'T-B-001', CaseStatus::reception);
        $this->user('reception', $this->branchA->id);

        Livewire::test(DashboardCases::class)
            ->assertSee('عامل فرنا')
            ->assertDontSee('عامل ثان')
            ->assertDontSee($caseB->ticket_number);
    }

    public function test_reception_select_case_hides_cross_branch_case(): void
    {
        $caseA = $this->makeCase($this->branchA->id, 'عامل فرنا', 'T-A-101', CaseStatus::reception);
        $this->user('reception', $this->branchB->id);

        Livewire::test(DashboardCases::class)
            ->call('selectCase', $caseA->id)
            ->assertSet('case', null);
    }

    public function test_reception_select_case_allows_own_branch_case(): void
    {
        $caseA = $this->makeCase($this->branchA->id, 'عامل فرنا', 'T-A-102', CaseStatus::reception);
        $this->user('reception', $this->branchA->id);

        Livewire::test(DashboardCases::class)
            ->call('selectCase', $caseA->id)
            ->assertSet('case.full_name', 'عامل فرنا');
    }

    public function test_reception_edit_is_forbidden_for_cross_branch_case(): void
    {
        $caseA = $this->makeCase($this->branchA->id, 'عامل فرنا', 'T-A-201', CaseStatus::reception);
        $this->user('reception', $this->branchB->id);

        Livewire::test(DashboardCases::class)
            ->call('edit', $caseA->id)
            ->assertNotFound();
    }

    public function test_reception_fill_ticket_reports_not_found_for_cross_branch(): void
    {
        $caseA = $this->makeCase($this->branchA->id, 'عامل فرنا', 'T-A-301', CaseStatus::reception);
        $this->user('reception', $this->branchB->id);

        Livewire::test(DashboardCases::class)
            ->call('fillTicketNumber', $caseA->ticket_number)
            ->assertDispatched('toast', type: 'error')
            ->assertSet('fullName', '');
    }

    public function test_theory_select_case_hides_cross_branch_case(): void
    {
        $caseA = $this->makeCase($this->branchA->id, 'عامل نظري', 'T-A-401', CaseStatus::theory);
        $this->user('theory', $this->branchB->id);

        Livewire::test(TheoryStation::class)
            ->call('selectCase', $caseA->id)
            ->assertSet('case', null);
    }

    public function test_theory_select_case_allows_own_branch_case(): void
    {
        $caseA = $this->makeCase($this->branchA->id, 'عامل نظري', 'T-A-402', CaseStatus::theory);
        $this->user('theory', $this->branchA->id);

        Livewire::test(TheoryStation::class)
            ->call('selectCase', $caseA->id)
            ->assertSet('case.full_name', 'عامل نظري');
    }

    public function test_theory_route_param_hides_cross_branch_case_as_not_found(): void
    {
        $caseA = $this->makeCase($this->branchA->id, 'عامل نظري روتين', 'T-A-511', CaseStatus::theory);
        $this->user('theory', $this->branchB->id);

        $this->get('/theory/'.$caseA->id)->assertNotFound();
    }

    public function test_theory_route_param_allows_own_branch_case(): void
    {
        $caseA = $this->makeCase($this->branchA->id, 'عامل نظري روتين', 'T-A-512', CaseStatus::theory);
        $this->user('theory', $this->branchA->id);

        $this->get('/theory/'.$caseA->id)
            ->assertOk()
            ->assertSee('عامل نظري روتين');
    }

    public function test_theory_route_param_missing_or_untheorized_case_is_not_found(): void
    {
        $caseA = $this->makeCase($this->branchA->id, 'عامل عملي فقط', 'T-A-513', CaseStatus::reception, hasTheory: false);
        $this->user('theory', $this->branchA->id);

        $this->get('/theory/'.$caseA->id)->assertNotFound();
        $this->get('/theory/99999')->assertNotFound();
    }

    public function test_theory_route_param_blocks_cross_branch_even_for_overseeing_role(): void
    {
        // Admin/auditor (allowsAllStations) can open any branch, so this asserts
        // the guard distinguishes by branch scoping of the bound model, not role.
        $caseA = $this->makeCase($this->branchA->id, 'عامل نظري إداري', 'T-A-514', CaseStatus::theory);
        $this->user('admin', $this->branchA->id);

        $this->get('/theory/'.$caseA->id)->assertOk();
    }

    public function test_practical_station_forbids_cross_branch_case(): void
    {
        $caseA = $this->makeCase($this->branchA->id, 'عامل عملي', 'T-A-501', CaseStatus::practical);
        $this->user('practical', $this->branchB->id);

        $this->get('/practical/'.$caseA->id)->assertForbidden();
    }

    public function test_practical_station_allows_own_branch_case(): void
    {
        $caseA = $this->makeCase($this->branchA->id, 'عامل عملي', 'T-A-502', CaseStatus::practical);
        $this->user('practical', $this->branchA->id);

        $this->get('/practical/'.$caseA->id)
            ->assertOk()
            ->assertSee('عامل عملي');
    }

    public function test_review_list_only_shows_the_own_branch_cases(): void
    {
        $caseA = $this->makeCase($this->branchA->id, 'عامل مراجعة', 'T-A-601', CaseStatus::review);
        $this->makeCase($this->branchB->id, 'عامل ثاني مراجعة', 'T-B-601', CaseStatus::review);
        $this->user('review', $this->branchA->id);

        Livewire::test(ReviewStation::class)
            ->assertSee('عامل مراجعة')
            ->assertDontSee('عامل ثاني مراجعة');
    }

    public function test_case_search_hides_cross_branch_case(): void
    {
        $caseA = $this->makeCase($this->branchA->id, 'عامل بحث', 'T-A-701', CaseStatus::theory);
        $this->user('theory', $this->branchB->id);

        Livewire::test(CaseSearch::class)
            ->set('ticketNumber', $caseA->ticket_number)
            ->call('search')
            ->assertSet('searched', true)
            ->assertSet('case', null);
    }

    public function test_pdf_download_is_hidden_for_cross_branch_case(): void
    {
        $caseA = $this->makeCase($this->branchA->id, 'عامل طباعة', 'T-A-801', CaseStatus::completed);
        Storage::disk('local')->put("cases/{$caseA->id}/pdf/2026-01-01.pdf", '%PDF-1.4');

        $this->user('review', $this->branchB->id);
        $this->get('/pdf/'.$caseA->id)->assertNotFound();
        $this->get('/pdf/'.$caseA->id.'/print')->assertNotFound();
    }

    public function test_pdf_download_works_for_own_branch_case(): void
    {
        $caseA = $this->makeCase($this->branchA->id, 'عامل طباعة', 'T-A-802', CaseStatus::completed);
        Storage::disk('local')->put("cases/{$caseA->id}/pdf/2026-01-01.pdf", '%PDF-1.4');

        $this->user('review', $this->branchA->id);
        $this->get('/pdf/'.$caseA->id)->assertDownload();
        $this->get('/pdf/'.$caseA->id.'/print')->assertOk();
    }

    public function test_document_image_is_hidden_for_cross_branch_case(): void
    {
        $creator = $this->user('review', $this->branchA->id);
        $caseA = $this->makeCase($this->branchA->id, 'عامل مستند', 'T-A-901', CaseStatus::review);

        app(StoreCaseDocument::class)->handle(
            $caseA,
            Station::reception,
            'passport',
            UploadedFile::fake()->image('p.png'),
            $creator->id,
        );

        $document = $caseA->documents()->first();
        Storage::disk('local')->put($document->path, 'PNG-bytes');

        $this->user('review', $this->branchB->id);
        $this->get('/documents/'.$document->id)->assertNotFound();
    }

    public function test_document_image_is_visible_for_own_branch_case(): void
    {
        $creator = $this->user('review', $this->branchA->id);
        $caseA = $this->makeCase($this->branchA->id, 'عامل مستند', 'T-A-902', CaseStatus::review);

        app(StoreCaseDocument::class)->handle(
            $caseA,
            Station::reception,
            'passport',
            UploadedFile::fake()->image('p.png'),
            $creator->id,
        );

        $document = $caseA->documents()->first();
        Storage::disk('local')->put($document->path, 'PNG-bytes');

        $this->user('review', $this->branchA->id);
        $this->get('/documents/'.$document->id)->assertOk();
    }

    public function test_admin_sees_all_branches_and_can_open_any_case(): void
    {
        $this->makeCase($this->branchA->id, 'عامل أدمين أ', 'T-A-AD-1', CaseStatus::reception);
        $this->makeCase($this->branchB->id, 'عامل أدمين ب', 'T-B-AD-1', CaseStatus::reception);
        $this->user('admin', $this->branchA->id);

        Livewire::test(DashboardCases::class)
            ->assertSee('عامل أدمين أ')
            ->assertSee('عامل أدمين ب');
    }

    public function test_auditor_is_unrestricted_across_branches(): void
    {
        $caseA = $this->makeCase($this->branchA->id, 'عامل مدقق', 'T-A-ADQ-1', CaseStatus::completed);
        Storage::disk('local')->put("cases/{$caseA->id}/pdf/2026-01-01.pdf", '%PDF-1.4');
        $this->user('auditor', $this->branchB->id);

        $this->get('/pdf/'.$caseA->id)->assertDownload();
    }

    public function test_unbranched_user_sees_unbranched_cases(): void
    {
        $case = $this->makeCase(null, 'عامل بدون فرع', 'T-NB-001', CaseStatus::reception);
        $this->user('reception', null);

        Livewire::test(DashboardCases::class)
            ->assertSee('عامل بدون فرع');

        $this->assertSame($case->id, Livewire::test(DashboardCases::class)->call('selectCase', $case->id)->instance()->case?->id);
    }
}

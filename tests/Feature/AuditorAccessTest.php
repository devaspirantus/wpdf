<?php

namespace Tests\Feature;

use App\Actions\StoreCaseDocument;
use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Livewire\CameraCapture;
use App\Livewire\PracticalStation;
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

class AuditorAccessTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAuditor(): User
    {
        $user = User::factory()->create(['role' => 'auditor']);
        $this->actingAs($user);

        return $user;
    }

    private function createCase(CaseStatus $status = CaseStatus::review): WorkerCase
    {
        return WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'محمود علي',
            'passport_number' => 'P1234567',
            'ticket_number' => 'T-2001',
            'status' => $status,
        ]);
    }

    public function test_auditor_cannot_access_admin_users(): void
    {
        $this->actingAsAuditor();

        $this->get(route('admin.users'))->assertForbidden();
    }

    public function test_auditor_can_open_the_dashboard(): void
    {
        $this->actingAsAuditor();

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_auditor_can_see_all_cases_in_the_dashboard(): void
    {
        $this->actingAsAuditor();
        $case = $this->createCase();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('محمود علي')
            ->assertSee('T-2001');
    }

    public function test_auditor_cannot_advance_a_theory_case(): void
    {
        $this->actingAsAuditor();
        $theoryCase = $this->createCase(CaseStatus::theory);

        Livewire::test(TheoryStation::class, ['case' => $theoryCase])
            ->call('advance')
            ->assertForbidden();
    }

    public function test_auditor_cannot_save_the_practical_evaluation(): void
    {
        $this->actingAsAuditor();
        $practicalCase = $this->createCase(CaseStatus::practical);

        Livewire::test(PracticalStation::class, ['case' => $practicalCase])
            ->set('scores', ['1' => 5])
            ->call('saveEvaluation')
            ->assertForbidden();
    }

    public function test_auditor_cannot_sign_the_practical_evaluation(): void
    {
        $this->actingAsAuditor();
        $practicalCase = $this->createCase(CaseStatus::practical);

        Livewire::test(PracticalStation::class, ['case' => $practicalCase])
            ->call('signEvaluation')
            ->assertForbidden();
    }

    public function test_auditor_cannot_return_a_case_from_review(): void
    {
        $this->actingAsAuditor();
        $case = $this->createCase();

        Livewire::test(ReviewStation::class)
            ->call('selectCase', $case->id)
            ->set('returnStation', 'reception')
            ->set('returnNote', 'ملاحظة')
            ->call('submitReturn')
            ->assertForbidden();
    }

    public function test_auditor_cannot_generate_a_pdf_from_review(): void
    {
        $this->actingAsAuditor();
        $case = $this->createCase();

        Livewire::test(ReviewStation::class)
            ->call('selectCase', $case->id)
            ->call('generatePdf')
            ->assertForbidden();
    }

    public function test_auditor_cannot_create_a_case_from_reception(): void
    {
        $this->actingAsAuditor();
        $branchId = Branch::factory()->create()->id;

        Livewire::test(DashboardCases::class)
            ->set('fullName', 'عامل جديد')
            ->set('branchId', $branchId)
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('passportNumber', 'P9000001')
            ->set('ticketNumber', 'T-9001')
            ->call('create')
            ->assertForbidden();
    }

    public function test_auditor_cannot_edit_a_case_from_reception(): void
    {
        $this->actingAsAuditor();
        $case = $this->createCase(CaseStatus::reception);

        Livewire::test(DashboardCases::class)
            ->call('edit', $case->id)
            ->assertForbidden();
    }

    public function test_auditor_cannot_advance_a_reception_case(): void
    {
        $this->actingAsAuditor();
        $case = $this->createCase(CaseStatus::reception);

        Livewire::test(DashboardCases::class)
            ->call('selectCase', $case->id)
            ->call('advance')
            ->assertForbidden();
    }

    public function test_auditor_cannot_save_a_camera_image(): void
    {
        $this->actingAsAuditor();
        $case = $this->createCase(CaseStatus::reception);

        $component = Livewire::test(CameraCapture::class, [
            'caseId' => $case->id,
            'station' => Station::reception,
            'type' => 'worker_photo',
            'label' => 'صورة العامل',
        ]);

        $component->call('saveImage', 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')
            ->assertForbidden();
    }

    public function test_auditor_can_open_station_pages_read_only(): void
    {
        $this->actingAsAuditor();

        $this->get(route('theory'))->assertOk();
        $this->get(route('review'))->assertOk();
    }

    public function test_auditor_can_view_document_images(): void
    {
        $auditor = $this->actingAsAuditor();
        $case = $this->createCase();

        $document = app(StoreCaseDocument::class)->handle(
            $case,
            Station::reception,
            'worker_photo',
            UploadedFile::fake()->image('worker.png'),
            $auditor->id,
        );

        $this->get(route('documents.show', $document))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_auditor_can_download_an_existing_pdf(): void
    {
        $this->actingAsAuditor();
        $case = $this->createCase();

        Storage::disk('local')->put('cases/'.$case->id.'/pdf/report.pdf', '%PDF-1.4');

        $this->get(route('pdf.download', $case))->assertOk();
    }

    public function test_auditor_can_view_the_case_details_in_review_read_only(): void
    {
        $this->actingAsAuditor();
        $case = $this->createCase();

        Livewire::test(ReviewStation::class)
            ->call('selectCase', $case->id)
            ->assertOk()
            ->assertSee('محمود علي')
            ->assertDontSee('wire:click="generatePdf"')
            ->assertDontSee('إرجاع الملف إلى محطة');
    }
}

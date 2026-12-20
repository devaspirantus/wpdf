<?php

namespace Tests\Feature;

use App\Enums\CaseStatus;
use App\Enums\Role;
use App\Livewire\Admin\Pdfs;
use App\Models\Branch;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPdfsTest extends TestCase
{
    use RefreshDatabase;

    private function makeCase(array $overrides = []): WorkerCase
    {
        return WorkerCase::create(array_merge([
            'branch_id' => Branch::factory()->create()->id,
            'full_name' => 'أحمد محمد',
            'occupation' => 'فني صيانة كهربائية',
            'passport_number' => 'P1234567',
            'ticket_number' => 'T-PDF-1',
            'status' => CaseStatus::completed,
        ], $overrides));
    }

    private function withPdf(WorkerCase $case, string $file): void
    {
        Storage::disk('local')->put("cases/{$case->id}/pdf/{$file}", 'fake-pdf');
    }

    public function test_admin_can_access_the_pdfs_screen(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        $this->get('/admin/pdfs')->assertOk();
    }

    public function test_guest_is_redirected_from_the_pdfs_screen(): void
    {
        $this->get('/admin/pdfs')->assertRedirect('/login');
    }

    public function test_non_admin_roles_cannot_access_the_pdfs_screen(): void
    {
        foreach ([Role::reception, Role::theory, Role::practical, Role::review, Role::auditor] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));

            $this->get('/admin/pdfs')
                ->assertForbidden()
                ->assertSee('غير مصرح لك بالدخول لهذه المحطة');
        }
    }

    public function test_screen_lists_only_cases_that_have_a_pdf(): void
    {
        Storage::fake('local');

        $withPdf = $this->makeCase(['full_name' => 'خالد سالم', 'ticket_number' => 'T-PDF-A']);
        $this->withPdf($withPdf, 'T-PDF-A_2026-12-20_v1.pdf');
        $this->makeCase(['full_name' => 'بلا_pdf_1', 'ticket_number' => 'T-PDF-B', 'status' => CaseStatus::completed]);
        $this->makeCase(['full_name' => 'قيد_المراجعة', 'ticket_number' => 'T-PDF-C', 'status' => CaseStatus::review]);
        Storage::disk('local')->put('cases/999/pdf/orphan_2026-12-20_v1.pdf', 'orphan-pdf');

        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        $this->get('/admin/pdfs')
            ->assertSee('خالد سالم')
            ->assertSee('T-PDF-A')
            ->assertDontSee('بلا_pdf_1')
            ->assertDontSee('قيد_المراجعة');
    }

    public function test_search_filters_pdfs(): void
    {
        Storage::fake('local');

        $a = $this->makeCase(['full_name' => 'أحمد محمد', 'ticket_number' => 'T-PDF-X']);
        $this->withPdf($a, 'T-PDF-X_2026-12-20_v1.pdf');
        $b = $this->makeCase(['full_name' => 'خالد سالم', 'ticket_number' => 'T-PDF-Y']);
        $this->withPdf($b, 'T-PDF-Y_2026-12-20_v1.pdf');

        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(Pdfs::class)
            ->set('search', 'خالد')
            ->assertSee('خالد سالم')
            ->assertDontSee('أحمد محمد');
    }

    public function test_admin_can_delete_a_case_pdf_and_its_files(): void
    {
        Storage::fake('local');

        $case = $this->makeCase();
        $this->withPdf($case, 'T-PDF-1_2026-12-19_v1.pdf');
        Storage::disk('local')->put("cases/{$case->id}/pdf/T-PDF-1_2026-12-20_v1.pdf", 'fake-pdf-2');

        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(Pdfs::class)
            ->call('delete', $case->id)
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'تم حذف ملف الـPDF', type: 'success');

        Storage::disk('local')->assertMissing("cases/{$case->id}/pdf/T-PDF-1_2026-12-19_v1.pdf");
        Storage::disk('local')->assertMissing("cases/{$case->id}/pdf/T-PDF-1_2026-12-20_v1.pdf");
        $this->assertFalse(Storage::disk('local')->exists("cases/{$case->id}/pdf"));

        $this->assertDatabaseHas('worker_cases', ['id' => $case->id]);
    }

    public function test_delete_keeps_other_case_files_intact(): void
    {
        Storage::fake('local');

        $keep = $this->makeCase(['full_name' => 'يبقى', 'ticket_number' => 'T-PDF-KEEP']);
        $other = $this->makeCase(['full_name' => 'يُحذف', 'ticket_number' => 'T-PDF-DROP']);
        $this->withPdf($keep, 'T-PDF-KEEP_2026-12-20_v1.pdf');
        $this->withPdf($other, 'T-PDF-DROP_2026-12-20_v1.pdf');

        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(Pdfs::class)->call('delete', $other->id)->assertHasNoErrors();

        Storage::disk('local')->assertExists("cases/{$keep->id}/pdf/T-PDF-KEEP_2026-12-20_v1.pdf");
        $this->assertFalse(Storage::disk('local')->exists("cases/{$other->id}/pdf"));
    }

    public function test_screen_is_empty_after_all_pdfs_are_deleted(): void
    {
        Storage::fake('local');

        $case = $this->makeCase();
        $this->withPdf($case, 'T-PDF-1_2026-12-20_v1.pdf');

        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        $list = Livewire::test(Pdfs::class);
        $list->assertSee('T-PDF-1');
        $list->call('delete', $case->id);
        $list->assertDontSee('T-PDF-1');
        $list->assertSee('لا توجد ملفات PDF مطابقة للبحث.');
    }
}

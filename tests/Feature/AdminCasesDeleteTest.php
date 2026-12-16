<?php

namespace Tests\Feature;

use App\Enums\CaseStatus;
use App\Enums\Role;
use App\Enums\Station;
use App\Livewire\Admin\Cases;
use App\Models\Branch;
use App\Models\CaseReturn;
use App\Models\Document;
use App\Models\Evaluation;
use App\Models\StationVisit;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCasesDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function makeCase(array $overrides = []): WorkerCase
    {
        return WorkerCase::create(array_merge([
            'branch_id' => Branch::factory()->create()->id,
            'full_name' => 'أحمد محمد',
            'occupation' => 'فني صيانة كهربائية',
            'passport_number' => 'P1234567',
            'ticket_number' => 'T-DEL-1',
            'status' => CaseStatus::reception,
        ], $overrides));
    }

    public function test_admin_can_access_the_cases_screen(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        $this->get('/admin/cases')->assertOk();
    }

    public function test_guest_is_redirected_from_the_cases_screen(): void
    {
        $this->get('/admin/cases')->assertRedirect('/login');
    }

    public function test_non_admin_roles_cannot_access_the_cases_screen(): void
    {
        foreach ([Role::reception, Role::theory, Role::practical, Role::review] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));

            $this->get('/admin/cases')
                ->assertForbidden()
                ->assertSee('غير مصرح لك بالدخول لهذه المحطة');
        }
    }

    public function test_admin_sees_worker_cases_listed(): void
    {
        $this->makeCase(['full_name' => 'سارة علي', 'ticket_number' => 'T-DEL-LIST']);

        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        $this->get('/admin/cases')
            ->assertSee('سارة علي')
            ->assertSee('T-DEL-LIST');
    }

    public function test_search_filters_cases(): void
    {
        $this->makeCase(['full_name' => 'أحمد محمد', 'ticket_number' => 'T-DEL-A']);
        $this->makeCase(['full_name' => 'خالد سالم', 'passport_number' => 'P-XYZ-99', 'ticket_number' => 'T-DEL-B']);

        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(Cases::class)
            ->set('search', 'خالد')
            ->assertSee('خالد سالم')
            ->assertDontSee('أحمد محمد');
    }

    public function test_admin_can_delete_a_case_and_all_its_data(): void
    {
        Storage::fake('local');

        $case = $this->makeCase();

        $document = Document::create([
            'case_id' => $case->id,
            'station' => Station::reception,
            'type' => 'worker_photo',
            'path' => "cases/{$case->id}/reception/worker_photo.png",
            'created_by' => User::factory()->create()->id,
        ]);
        Storage::disk('local')->put($document->path, 'img');
        Storage::disk('local')->put("cases/{$case->id}/pdf/out.pdf", 'pdf');

        $evaluation = Evaluation::create([
            'case_id' => $case->id,
            'scores' => array_fill(0, 13, 3),
            'evaluator_name' => 'Evaluator',
            'evaluator_id_number' => 'ID-1',
            'evaluator_signature' => 'sig-e',
            'worker_signature' => 'sig-w',
        ]);

        $visit = StationVisit::create([
            'case_id' => $case->id,
            'station' => Station::reception,
            'user_id' => User::factory()->create()->id,
        ]);

        $return = CaseReturn::create([
            'case_id' => $case->id,
            'returned_to_station' => Station::theory,
            'note' => 'ملاحظة',
            'returned_by' => User::factory()->create()->id,
        ]);

        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(Cases::class)
            ->call('confirmDelete', $case->id)
            ->assertSet('deleteTicket', $case->ticket_number)
            ->set('ticketNumberConfirm', $case->ticket_number)
            ->call('delete')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'تم حذف ملف العامل', type: 'success');

        $this->assertDatabaseMissing('worker_cases', ['id' => $case->id]);
        $this->assertDatabaseMissing('documents', ['id' => $document->id]);
        $this->assertDatabaseMissing('evaluations', ['id' => $evaluation->id]);
        $this->assertDatabaseMissing('station_visits', ['id' => $visit->id]);
        $this->assertDatabaseMissing('case_returns', ['id' => $return->id]);

        Storage::disk('local')->assertMissing($document->path);
        Storage::disk('local')->assertMissing("cases/{$case->id}/pdf/out.pdf");
    }

    public function test_deletion_requires_typing_the_correct_ticket_number(): void
    {
        $case = $this->makeCase();

        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(Cases::class)
            ->call('confirmDelete', $case->id)
            ->set('ticketNumberConfirm', 'WRONG-TICKET')
            ->call('delete')
            ->assertHasErrors('ticketNumberConfirm')
            ->assertNotDispatched('toast');

        $this->assertDatabaseHas('worker_cases', ['id' => $case->id]);
    }

    public function test_cancel_delete_resets_the_confirmation_state(): void
    {
        $case = $this->makeCase();

        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(Cases::class)
            ->call('confirmDelete', $case->id)
            ->assertSet('deleteId', $case->id)
            ->call('cancelDelete')
            ->assertSet('deleteId', null)
            ->assertSet('ticketNumberConfirm', '');

        $this->assertDatabaseHas('worker_cases', ['id' => $case->id]);
    }
}

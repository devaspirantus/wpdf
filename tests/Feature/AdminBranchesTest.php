<?php

namespace Tests\Feature;

use App\Enums\CaseStatus;
use App\Enums\Role;
use App\Livewire\Admin\Branches;
use App\Models\Branch;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminBranchesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_branch_management(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        $this->get('/admin/branches')->assertOk()->assertSee('إدارة الفروع');
    }

    public function test_branch_page_shows_related_counts(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        $branch = Branch::query()->create(['name' => 'فرع اختبار']);
        $case = WorkerCase::query()->create([
            'full_name' => 'أحمد سمير',
            'occupation' => 'فني صيانة كهربائية',
            'branch_id' => $branch->id,
            'passport_number' => 'P-BRANCH-1',
            'ticket_number' => 'T-BRANCH-1',
            'status' => CaseStatus::reception,
        ]);
        User::factory()->create(['branch_id' => $branch->id]);

        Livewire::test(Branches::class)
            ->assertSee('فرع اختبار')
            ->assertSeeHtml('<td class="whitespace-nowrap">1</td>');
    }

    public function test_admin_cannot_delete_branch_with_linked_records(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        $branch = Branch::query()->create(['name' => 'فرع مرتبط']);
        WorkerCase::query()->create([
            'full_name' => 'أحمد سمير',
            'occupation' => 'فني صيانة كهربائية',
            'branch_id' => $branch->id,
            'passport_number' => 'P-BRANCH-2',
            'ticket_number' => 'T-BRANCH-2',
            'status' => CaseStatus::reception,
        ]);

        Livewire::test(Branches::class)
            ->call('delete', $branch->id)
            ->assertHasErrors(['delete' => 'لا يمكن حذف الفرع لوجود مهن أو ملفات أو مستخدمين مرتبطة به.']);

        $this->assertDatabaseHas('branches', ['id' => $branch->id]);
    }

    public function test_non_admin_cannot_open_branch_management(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::reception]));

        $this->get('/admin/branches')->assertForbidden();
    }
}

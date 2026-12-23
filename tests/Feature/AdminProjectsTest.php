<?php

namespace Tests\Feature;

use App\Enums\CaseStatus;
use App\Enums\Role;
use App\Livewire\Admin\Projects;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminProjectsTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdminUser(): User
    {
        $user = User::factory()->create(['role' => Role::admin]);
        $this->actingAs($user);

        return $user;
    }

    public function test_admin_can_open_project_management(): void
    {
        $this->actingAsAdminUser();

        $this->get('/admin/projects')->assertOk()->assertSee('إدارة المشاريع');
    }

    public function test_admin_can_create_a_project(): void
    {
        $this->actingAsAdminUser();

        Livewire::test(Projects::class)
            ->set('name', 'برج المملكة')
            ->call('create');

        $this->assertDatabaseHas('projects', ['name' => 'برج المملكة']);
    }

    public function test_project_name_must_be_unique(): void
    {
        $this->actingAsAdminUser();
        Project::factory()->create(['name' => 'برج المملكة']);

        Livewire::test(Projects::class)
            ->set('name', 'برج المملكة')
            ->call('create')
            ->assertHasErrors('name');

        $this->assertDatabaseCount('projects', 1);
    }

    public function test_admin_can_update_a_project(): void
    {
        $this->actingAsAdminUser();
        $project = Project::factory()->create(['name' => 'مشروع قديم']);

        Livewire::test(Projects::class)
            ->call('edit', $project->id)
            ->set('name', 'مشروع جديد')
            ->call('update');

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => 'مشروع جديد']);
    }

    public function test_admin_can_delete_an_unlinked_project(): void
    {
        $this->actingAsAdminUser();
        $project = Project::factory()->create();

        Livewire::test(Projects::class)
            ->call('delete', $project->id);

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_admin_cannot_delete_project_with_linked_cases(): void
    {
        $this->actingAsAdminUser();
        $project = Project::factory()->create();
        WorkerCase::query()->create([
            'full_name' => 'أحمد سمير',
            'occupation' => 'فني صيانة كهربائية',
            'passport_number' => 'P-PROJ-1',
            'ticket_number' => 'T-PROJ-1',
            'status' => CaseStatus::reception,
            'project_id' => $project->id,
        ]);

        Livewire::test(Projects::class)
            ->call('delete', $project->id)
            ->assertHasErrors(['delete' => 'لا يمكن حذف المشروع لوجود ملفات عمال مرتبطة به.']);

        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    public function test_non_admin_cannot_open_project_management(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::reception]));

        $this->get('/admin/projects')->assertForbidden();
    }
}

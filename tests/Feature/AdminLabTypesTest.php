<?php

namespace Tests\Feature;

use App\Enums\CaseStatus;
use App\Enums\Role;
use App\Livewire\Admin\LabTypes;
use App\Models\LabType;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLabTypesTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdminUser(): User
    {
        $user = User::factory()->create(['role' => Role::admin]);
        $this->actingAs($user);

        return $user;
    }

    public function test_admin_can_open_lab_type_management(): void
    {
        $this->actingAsAdminUser();

        $this->get('/admin/lab-types')->assertOk()->assertSee('أنواع المختبر');
    }

    public function test_admin_can_create_a_lab_type(): void
    {
        $this->actingAsAdminUser();

        Livewire::test(LabTypes::class)
            ->set('name', 'كهرباء')
            ->call('create');

        $this->assertDatabaseHas('lab_types', ['name' => 'كهرباء']);
    }

    public function test_lab_type_name_must_be_unique(): void
    {
        $this->actingAsAdminUser();
        LabType::factory()->create(['name' => 'كهرباء']);

        Livewire::test(LabTypes::class)
            ->set('name', 'كهرباء')
            ->call('create')
            ->assertHasErrors('name');

        $this->assertDatabaseCount('lab_types', 1);
    }

    public function test_admin_can_update_a_lab_type(): void
    {
        $this->actingAsAdminUser();
        $labType = LabType::factory()->create(['name' => 'كهرباء قديم']);

        Livewire::test(LabTypes::class)
            ->call('edit', $labType->id)
            ->set('name', 'كهرباء جديد')
            ->call('update');

        $this->assertDatabaseHas('lab_types', ['id' => $labType->id, 'name' => 'كهرباء جديد']);
    }

    public function test_admin_can_delete_an_unlinked_lab_type(): void
    {
        $this->actingAsAdminUser();
        $labType = LabType::factory()->create();

        Livewire::test(LabTypes::class)
            ->call('delete', $labType->id);

        $this->assertDatabaseMissing('lab_types', ['id' => $labType->id]);
    }

    public function test_admin_cannot_delete_lab_type_with_linked_cases(): void
    {
        $this->actingAsAdminUser();
        $labType = LabType::factory()->create();
        WorkerCase::query()->create([
            'full_name' => 'أحمد سمير',
            'occupation' => 'فني صيانة كهربائية',
            'passport_number' => 'P-LAB-1',
            'ticket_number' => 'T-LAB-1',
            'status' => CaseStatus::reception,
            'lab_type_id' => $labType->id,
        ]);

        Livewire::test(LabTypes::class)
            ->call('delete', $labType->id)
            ->assertHasErrors(['delete' => 'لا يمكن حذف نوع المختبر لوجود ملفات عمال مرتبطة به.']);

        $this->assertDatabaseHas('lab_types', ['id' => $labType->id]);
    }

    public function test_non_admin_cannot_open_lab_type_management(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::reception]));

        $this->get('/admin/lab-types')->assertForbidden();
    }
}

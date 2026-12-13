<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Users;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_the_users_screen(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        $this->get('/admin/users')->assertOk();
    }

    public function test_guest_is_redirected_from_the_users_screen(): void
    {
        $this->get('/admin/users')->assertRedirect('/login');
    }

    public function test_reception_user_cannot_access_the_users_screen(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::reception]));

        $this->get('/admin/users')
            ->assertForbidden()
            ->assertSee('غير مصرح لك بالدخول لهذه المحطة');
    }

    public function test_theory_user_cannot_access_the_users_screen(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::theory]));

        $this->get('/admin/users')->assertForbidden();
    }

    public function test_practical_user_cannot_access_the_users_screen(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::practical]));

        $this->get('/admin/users')->assertForbidden();
    }

    public function test_review_user_cannot_access_the_users_screen(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::review]));

        $this->get('/admin/users')->assertForbidden();
    }

    public function test_all_users_are_listed(): void
    {
        $user = User::factory()->create(['name' => 'أحمد محمد']);
        User::factory()->create(['role' => Role::admin]);

        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        $this->get('/admin/users')
            ->assertSee('أحمد محمد')
            ->assertSee($user->email);
    }

    public function test_admin_can_create_a_user(): void
    {
        $branch = Branch::factory()->create(['name' => 'فرع الرياض']);

        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(Users::class)
            ->set('name', 'سارة علي')
            ->set('email', 'sara@example.com')
            ->set('password', 'secret123')
            ->set('password_confirmation', 'secret123')
            ->set('role', 'theory')
            ->set('branchId', $branch->id)
            ->call('create')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'تم إنشاء المستخدم بنجاح', type: 'success');

        $this->assertDatabaseHas('users', [
            'name' => 'سارة علي',
            'email' => 'sara@example.com',
            'role' => Role::theory->value,
            'branch_id' => $branch->id,
        ]);
    }

    public function test_creating_a_user_validates_required_fields(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(Users::class)
            ->call('create')
            ->assertHasErrors(['name', 'email', 'password', 'role']);
    }

    public function test_a_duplicate_email_cannot_be_created(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(Users::class)
            ->set('name', 'مستخدم مكرر')
            ->set('email', 'taken@example.com')
            ->set('password', 'secret123')
            ->set('password_confirmation', 'secret123')
            ->set('role', 'review')
            ->call('create')
            ->assertHasErrors('email');
    }

    public function test_admin_can_update_a_user(): void
    {
        $branch = Branch::factory()->create(['name' => 'فرع جدة']);

        $user = User::factory()->create([
            'name' => 'قادم',
            'role' => Role::theory,
        ]);

        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(Users::class)
            ->call('edit', $user->id)
            ->set('name', 'محدّث')
            ->set('role', Role::practical->value)
            ->set('branchId', $branch->id)
            ->call('update')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'تم تحديث المستخدم بنجاح', type: 'success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'محدّث',
            'role' => Role::practical->value,
            'branch_id' => $branch->id,
        ]);
    }

    public function test_admin_can_assign_a_role_to_a_user_without_one(): void
    {
        $user = User::factory()->create(['role' => null]);

        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(Users::class)
            ->assertSee('غير محدد')
            ->call('edit', $user->id)
            ->assertSet('role', '')
            ->call('update')
            ->assertHasErrors(['role' => 'required'])
            ->assertSee('يرجى اختيار دور للمستخدم')
            ->set('role', Role::reception->value)
            ->call('update')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => Role::reception->value,
        ]);
    }

    public function test_updating_with_the_same_email_is_allowed(): void
    {
        $user = User::factory()->create(['role' => Role::theory]);

        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(Users::class)
            ->call('edit', $user->id)
            ->set('name', 'اسم جديد')
            ->call('update')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'اسم جديد',
            'email' => $user->email,
        ]);
    }

    public function test_admin_can_reset_a_user_password(): void
    {
        $user = User::factory()->create(['role' => Role::theory]);

        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(Users::class)
            ->call('edit', $user->id)
            ->set('password', 'newpass123')
            ->set('password_confirmation', 'newpass123')
            ->call('update')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
    }

    public function test_admin_cannot_change_own_role_away_from_admin(): void
    {
        $admin = User::factory()->create(['role' => Role::admin]);

        $this->actingAs($admin);

        Livewire::test(Users::class)
            ->call('edit', $admin->id)
            ->set('role', Role::theory->value)
            ->call('update')
            ->assertHasErrors('role');

        $this->assertSame(Role::admin, $admin->fresh()->role);
    }

    public function test_admin_can_delete_a_user(): void
    {
        $user = User::factory()->create(['role' => Role::theory]);

        $this->actingAs(User::factory()->create(['role' => Role::admin]));

        Livewire::test(Users::class)
            ->call('delete', $user->id)
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'تم حذف المستخدم بنجاح', type: 'success');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $admin = User::factory()->create(['role' => Role::admin]);

        $this->actingAs($admin);

        Livewire::test(Users::class)
            ->call('delete', $admin->id)
            ->assertHasErrors('delete');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}

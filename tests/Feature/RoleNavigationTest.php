<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class RoleNavigationTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function loginAs(User $user): TestResponse
    {
        return $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);
    }

    public function test_every_role_lands_on_the_dashboard_after_login(): void
    {
        foreach (Role::cases() as $role) {
            $this->assertSame('dashboard', $role->landRoute());
        }
    }

    public function test_reception_user_is_redirected_to_the_dashboard_on_login(): void
    {
        $this->loginAs($this->createUser('reception'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_review_user_is_redirected_to_the_dashboard_on_login(): void
    {
        $this->loginAs($this->createUser('review'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_admin_user_is_redirected_to_the_dashboard_on_login(): void
    {
        $this->loginAs($this->createUser('admin'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_user_without_role_is_redirected_to_dashboard_on_login(): void
    {
        $this->loginAs(User::factory()->create())
            ->assertRedirect(route('dashboard'));
    }

    public function test_navigation_shows_only_dashboard_and_search_for_reception(): void
    {
        $this->actingAs($this->createUser('reception'));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('لوحة التحكم')
            ->assertSee(route('case.search'))
            ->assertDontSee('محطة الاستقبال')
            ->assertDontSee('قائمة الحالات')
            ->assertDontSee('محطة المراجعة');
    }

    public function test_navigation_shows_only_dashboard_and_search_for_admin(): void
    {
        $this->actingAs($this->createUser('admin'));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('لوحة التحكم')
            ->assertSee(route('case.search'))
            ->assertDontSee('إدارة المستخدمين</a>')
            ->assertDontSee('إنشاء نماذج الاختبار');
    }

    public function test_dashboard_shows_the_role_label_and_branch(): void
    {
        $user = User::factory()->create([
            'role' => 'reception',
            'branch' => 'فرع الرياض',
        ]);
        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee($user->role->label())
            ->assertSee('فرع الرياض')
            ->assertSee('إنشاء اختبار عامل جديد');
    }

    public function test_user_without_role_sees_dashboard_without_create_form(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee(__('غير محدد'))
            ->assertDontSee('إنشاء اختبار عامل جديد');
    }
}

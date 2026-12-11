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

<<<<<<< HEAD
    public function test_every_role_lands_on_the_dashboard_after_login(): void
    {
        foreach (Role::cases() as $role) {
            $this->assertSame('dashboard', $role->landRoute());
        }
=======
    public function test_role_land_route_returns_the_correct_route_name(): void
    {
        $this->assertSame('dashboard', Role::reception->landRoute());
        $this->assertSame('dashboard', Role::theory->landRoute());
        $this->assertSame('dashboard', Role::practical->landRoute());
        $this->assertSame('review', Role::review->landRoute());
        $this->assertSame('admin.users', Role::admin->landRoute());
>>>>>>> origin/master
    }

    public function test_reception_user_is_redirected_to_the_dashboard_on_login(): void
    {
<<<<<<< HEAD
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
=======
        $user = $this->createUser('reception');

        $this->loginAs($user)
            ->assertRedirect(route('dashboard'));
    }

    public function test_theory_user_is_redirected_to_the_dashboard_on_login(): void
    {
        $user = $this->createUser('theory');

        $this->loginAs($user)
            ->assertRedirect(route('dashboard'));
    }

    public function test_practical_user_is_redirected_to_the_dashboard_on_login(): void
    {
        $user = $this->createUser('practical');

        $this->loginAs($user)
            ->assertRedirect(route('dashboard'));
    }

    public function test_review_user_is_redirected_to_the_review_station_on_login(): void
    {
        $user = $this->createUser('review');

        $this->loginAs($user)
            ->assertRedirect(route('review'));
    }

    public function test_user_without_role_is_redirected_to_dashboard_on_login(): void
    {
        $user = User::factory()->create();

        $this->loginAs($user)
            ->assertRedirect(route('dashboard'));
    }

    public function test_reception_navigation_shows_only_the_reception_station_link(): void
    {
        $user = $this->createUser('reception');
        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('حالات العمال')
            ->assertDontSee('بحث عن الحالات')
            ->assertDontSee('محطة المراجعة');
    }

    public function test_theory_navigation_shows_the_theory_station_link(): void
    {
        $user = $this->createUser('theory');
        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('بدء الاختبار النظري')
            ->assertDontSee('بحث عن الحالات')
            ->assertDontSee('محطة الاستقبال')
            ->assertDontSee('محطة المراجعة');
    }

    public function test_practical_navigation_shows_no_station_link_but_the_pending_table(): void
    {
        $user = $this->createUser('practical');
        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('بحث عن الحالات')
            ->assertDontSee('محطة الاستقبال')
            ->assertDontSee('محطة المراجعة');
    }

    public function test_review_navigation_shows_only_the_review_station_link(): void
    {
        $user = $this->createUser('review');
        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('محطة المراجعة')
            ->assertDontSee('محطة الاستقبال')
            ->assertDontSee('بحث عن الحالات');
    }

    public function test_dashboard_shows_the_role_label_and_case_list(): void
    {
        $user = $this->createUser('reception');
>>>>>>> origin/master
        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee($user->role->label())
<<<<<<< HEAD
            ->assertSee('فرع الرياض')
            ->assertSee('إنشاء اختبار عامل جديد');
    }

    public function test_user_without_role_sees_dashboard_without_create_form(): void
    {
        $this->actingAs(User::factory()->create());
=======
            ->assertSee('حالات العمال');
    }

    public function test_dashboard_shows_a_message_for_a_user_without_a_role(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
>>>>>>> origin/master

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee(__('غير محدد'))
<<<<<<< HEAD
            ->assertDontSee('إنشاء اختبار عامل جديد');
=======
            ->assertSee(__('لم يتم تحديد محطة لمستخدمك بعد. تواصل مع الإدارة.'));
>>>>>>> origin/master
    }
}

<?php

namespace Tests\Feature;

use App\Enums\CaseStatus;
use App\Livewire\Reception\DashboardCases;
use App\Models\User;
use App\Models\WorkerCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardCasesTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsReceptionUser(): User
    {
        $user = User::factory()->create(['role' => 'reception']);
        $this->actingAs($user);

        return $user;
    }

    private function createCase(array $overrides = []): WorkerCase
    {
        return WorkerCase::create(array_merge([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'أحمد محمد',
            'passport_number' => 'P1234567',
            'ticket_number' => 'T-1001',
            'status' => CaseStatus::reception,
        ], $overrides));
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_theory_user_does_not_see_reception_component(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'theory']));

        $this->get('/dashboard')
            ->assertOk()
            ->assertDontSee('إنشاء ملف عامل جديد')
            ->assertDontSee('إنشاء الحالة');
    }

    public function test_practical_user_does_not_see_reception_component(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'practical']));

        $this->get('/dashboard')
            ->assertOk()
            ->assertDontSee('إنشاء ملف عامل جديد')
            ->assertDontSee('إنشاء الحالة');
    }

    public function test_reception_user_sees_reception_component_on_dashboard(): void
    {
        $this->actingAsReceptionUser();

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('إنشاء ملف عامل جديد')
            ->assertSee('حالات العمال')
            ->assertSee('اسم العامل')
            ->assertSee('المهنة')
            ->assertSee('رقم الجواز')
            ->assertSee('رقم التذكرة');
    }

    public function test_reception_user_can_create_a_case_from_dashboard(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(DashboardCases::class)
            ->set('fullName', 'محمود علي')
            ->set('occupation', 'فني تكييف وتبريد')
            ->set('passportNumber', 'P-777')
            ->set('ticketNumber', 'T-5001')
            ->call('create')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'تم إنشاء حالة العامل بنجاح', type: 'success');

        $this->assertDatabaseHas('worker_cases', [
            'full_name' => 'محمود علي',
            'occupation' => 'فني تكييف وتبريد',
            'passport_number' => 'P-777',
            'ticket_number' => 'T-5001',
            'status' => CaseStatus::reception->value,
            'has_practical' => true,
            'evaluation_template_id' => null,
        ]);
    }

    public function test_duplicate_ticket_number_is_rejected_on_dashboard_create(): void
    {
        $this->actingAsReceptionUser();
        $this->createCase(['ticket_number' => 'T-DUP']);

        Livewire::test(DashboardCases::class)
            ->set('fullName', 'محمد')
            ->set('occupation', 'فني صيانة كهربائية')
            ->set('passportNumber', 'P-999')
            ->set('ticketNumber', 'T-DUP')
            ->call('create')
            ->assertHasErrors('ticketNumber');

        $this->assertDatabaseCount('worker_cases', 1);
    }

    public function test_empty_fields_are_rejected_on_dashboard_create(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(DashboardCases::class)
            ->call('create')
            ->assertHasErrors(['fullName', 'occupation', 'passportNumber', 'ticketNumber']);

        $this->assertDatabaseCount('worker_cases', 0);
    }

    public function test_dashboard_search_filters_cases(): void
    {
        $this->actingAsReceptionUser();
        $this->createCase(['full_name' => 'أحمد محمد', 'ticket_number' => 'T-6001']);
        $this->createCase(['full_name' => 'خالد علي', 'ticket_number' => 'T-6002']);

        Livewire::test(DashboardCases::class)
            ->set('search', 'أحمد')
            ->assertSee('أحمد محمد')
            ->assertDontSee('خالد علي');

        Livewire::test(DashboardCases::class)
            ->set('search', 'T-6002')
            ->assertSee('خالد علي')
            ->assertDontSee('أحمد محمد');
    }

    public function test_dashboard_shows_empty_message_when_no_cases(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(DashboardCases::class)
            ->assertSee('لا توجد حالات عمال حاليًا.');
    }

    public function test_has_practical_flag_is_respected_on_create(): void
    {
        $this->actingAsReceptionUser();

        Livewire::test(DashboardCases::class)
            ->set('fullName', 'سالم فهد')
            ->set('occupation', 'عمال التحميل والتنزيل')
            ->set('passportNumber', 'P-888')
            ->set('ticketNumber', 'T-7001')
            ->set('hasPractical', false)
            ->call('create')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('worker_cases', [
            'full_name' => 'سالم فهد',
            'has_practical' => false,
        ]);
    }
}

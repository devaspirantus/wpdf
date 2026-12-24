<?php

namespace Tests\Feature;

use App\Actions\StoreCaseDocument;
use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Livewire\TheoryPendingCases;
use App\Models\CaseReturn;
use App\Models\User;
use App\Models\WorkerCase;
use App\Queries\PendingTheoryCases;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class TheoryPendingDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function createTheoryUser(): User
    {
        return User::factory()->create(['role' => 'theory']);
    }

    private function createPendingCase(array $overrides = []): WorkerCase
    {
        return WorkerCase::create(array_merge([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'محمود علي',
            'passport_number' => 'P1234567',
            'ticket_number' => 'T-1001',
            'status' => CaseStatus::theory,
        ], $overrides));
    }

    public function test_theory_user_sees_the_pending_cases_table_on_the_dashboard(): void
    {
        $user = $this->createTheoryUser();
        $this->createPendingCase();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('طلبات المعمل النظري')
            ->assertSee('محمود علي')
            ->assertSee('المهنة')
            ->assertSee('فني صيانة كهربائية')
            ->assertSee('T-1001')
            ->assertSee('P1234567');
    }

    public function test_other_roles_do_not_see_the_theory_pending_table(): void
    {
        foreach (['reception', 'practical', 'review'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertDontSee('طلبات المعمل النظري');
        }
    }

    public function test_dashboard_shows_an_empty_state_when_no_cases_are_pending(): void
    {
        $user = $this->createTheoryUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('لا توجد طلبات محولة حالياً من الاستقبال.');
    }

    public function test_search_filters_by_ticket_number(): void
    {
        $user = $this->createTheoryUser();
        $this->actingAs($user);

        $this->createPendingCase(['ticket_number' => 'T-1001']);
        $this->createPendingCase([
            'ticket_number' => 'T-1002',
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'أحمد سعيد',
            'passport_number' => 'P9999999',
        ]);

        Livewire::test(TheoryPendingCases::class)
            ->set('search', 'T-1001')
            ->assertSee('T-1001', escape: false)
            ->assertDontSee('T-1002', escape: false);
    }

    public function test_search_filters_by_passport_number(): void
    {
        $user = $this->createTheoryUser();
        $this->actingAs($user);

        $this->createPendingCase(['passport_number' => 'P-AAA']);
        $this->createPendingCase([
            'passport_number' => 'P-BBB',
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'أحمد سعيد',
            'ticket_number' => 'T-2002',
        ]);

        Livewire::test(TheoryPendingCases::class)
            ->set('search', 'P-AAA')
            ->assertSee('P-AAA', escape: false)
            ->assertDontSee('P-BBB', escape: false);
    }

    public function test_queue_shows_count_badges_with_pending_and_returned_totals(): void
    {
        $user = $this->createTheoryUser();
        $this->actingAs($user);

        $this->createPendingCase(['ticket_number' => 'T-4001']);
        $this->createPendingCase(['ticket_number' => 'T-4002']);
        $returned = $this->createPendingCase(['ticket_number' => 'T-4003', 'status' => CaseStatus::returned]);
        CaseReturn::create([
            'case_id' => $returned->id,
            'returned_to_station' => Station::theory,
            'note' => 'ملاحظة',
            'returned_by' => $user->id,
            'assigned_to' => $user->id,
        ]);

        $component = Livewire::test(TheoryPendingCases::class);

        $this->assertSame(['pending' => 2, 'returned' => 1], $component->viewData('summary'));
    }

    public function test_queue_shows_the_next_action_for_each_case(): void
    {
        $user = $this->createTheoryUser();
        $this->actingAs($user);

        $this->createPendingCase(['ticket_number' => 'T-5001']);

        app(StoreCaseDocument::class)->handle(
            $this->createPendingCase(['ticket_number' => 'T-5002']),
            Station::theory,
            'theory_photo',
            UploadedFile::fake()->image('theory.png'),
            $user->id,
        );

        Livewire::test(TheoryPendingCases::class)
            ->assertSee('التقاط صورة النظرية')
            ->assertSee('التقدم للمحطة التالية');
    }

    public function test_returned_cases_appear_before_pending_cases(): void
    {
        $user = $this->createTheoryUser();
        $this->actingAs($user);

        $returned = $this->createPendingCase(['ticket_number' => 'T-9001', 'status' => CaseStatus::returned]);
        CaseReturn::create([
            'case_id' => $returned->id,
            'returned_to_station' => Station::theory,
            'note' => 'ملاحظة',
            'returned_by' => $user->id,
            'assigned_to' => $user->id,
        ]);
        sleep(1);
        $this->createPendingCase(['ticket_number' => 'T-9002']);

        $page = PendingTheoryCases::paginate();

        $this->assertSame(['T-9001', 'T-9002'], $page->pluck('ticket_number')->all());
    }

    public function test_pending_cases_are_limited_to_one_page(): void
    {
        for ($index = 1; $index <= 26; $index++) {
            $this->createPendingCase([
                'ticket_number' => sprintf('PAGED-T-%02d', $index),
                'passport_number' => sprintf('PAGED-P-%02d', $index),
            ]);
        }

        $page = PendingTheoryCases::paginate();

        $this->assertSame(25, $page->count());
        $this->assertSame(26, $page->total());
    }
}

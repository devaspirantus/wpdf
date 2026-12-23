<?php

namespace Tests\Feature;

use App\Actions\SaveEvaluation;
use App\Actions\SignEvaluation;
use App\Actions\StoreCaseDocument;
use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Livewire\PracticalPendingCases;
use App\Models\CaseReturn;
use App\Models\User;
use App\Models\WorkerCase;
use App\Queries\PendingPracticalCases;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class PracticalPendingDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function createPracticalUser(): User
    {
        return User::factory()->create(['role' => 'practical']);
    }

    private function createPendingCase(array $overrides = []): WorkerCase
    {
        return WorkerCase::create(array_merge([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'عبدالله حسن',
            'passport_number' => 'P7654321',
            'ticket_number' => 'T-2001',
            'status' => CaseStatus::practical,
        ], $overrides));
    }

    public function test_practical_user_sees_the_pending_cases_table_on_the_dashboard(): void
    {
        $user = $this->createPracticalUser();
        $this->createPendingCase();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('طلبات المعمل العملي')
            ->assertSee('عبدالله حسن')
            ->assertSee('T-2001')
            ->assertSee('P7654321');
    }

    public function test_other_roles_do_not_see_the_practical_pending_table(): void
    {
        foreach (['reception', 'theory', 'review'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertDontSee('طلبات المعمل العملي');
        }
    }

    public function test_dashboard_shows_an_empty_state_when_no_cases_are_pending(): void
    {
        $user = $this->createPracticalUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('لا توجد طلبات محولة حاليا للمعمل العملي.');
    }

    public function test_returned_to_practical_cases_appear_with_a_returned_badge(): void
    {
        $user = $this->createPracticalUser();
        $reviewer = $this->createPracticalUser();
        $case = $this->createPendingCase(['status' => CaseStatus::returned]);

        CaseReturn::create([
            'case_id' => $case->id,
            'returned_to_station' => Station::practical,
            'note' => 'ملاحظة الإرجاع',
            'returned_by' => $reviewer->id,
            'assigned_to' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('طلبات المعمل العملي')
            ->assertSee($case->full_name)
            ->assertSee('مُرجع')
            ->assertSee('ملاحظة الإرجاع: ملاحظة الإرجاع');
    }

    public function test_cases_returned_to_other_stations_do_not_appear(): void
    {
        $user = $this->createPracticalUser();
        $reviewer = $this->createPracticalUser();
        $this->createPendingCase([
            'ticket_number' => 'T-2002',
            'status' => CaseStatus::returned,
        ]);

        CaseReturn::create([
            'case_id' => WorkerCase::where('ticket_number', 'T-2002')->first()->id,
            'returned_to_station' => Station::theory,
            'note' => 'ملاحظة الإرجاع',
            'returned_by' => $reviewer->id,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('T-2002', escape: false);
    }

    public function test_search_filters_by_ticket_number(): void
    {
        $user = $this->createPracticalUser();
        $this->actingAs($user);

        $this->createPendingCase(['ticket_number' => 'T-2001']);
        $this->createPendingCase([
            'ticket_number' => 'T-2002',
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'سعيد محمد',
            'passport_number' => 'P5555555',
        ]);

        Livewire::test(PracticalPendingCases::class)
            ->set('search', 'T-2001')
            ->assertSee('T-2001', escape: false)
            ->assertDontSee('T-2002', escape: false);
    }

    public function test_search_filters_by_passport_number(): void
    {
        $user = $this->createPracticalUser();
        $this->actingAs($user);

        $this->createPendingCase(['passport_number' => 'P-XXX']);
        $this->createPendingCase([
            'passport_number' => 'P-YYY',
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'سعيد محمد',
            'ticket_number' => 'T-3002',
        ]);

        Livewire::test(PracticalPendingCases::class)
            ->set('search', 'P-XXX')
            ->assertSee('P-XXX', escape: false)
            ->assertDontSee('P-YYY', escape: false);
    }

    private const PNG_SIGNATURE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private function validScores(int $value = 3): array
    {
        $scores = [];
        foreach (SaveEvaluation::SECTIONS as $criteria) {
            foreach (array_keys($criteria) as $key) {
                $scores[$key] = $value;
            }
        }

        return $scores;
    }

    public function test_queue_shows_count_badges_with_pending_and_returned_totals(): void
    {
        $user = $this->createPracticalUser();
        $this->actingAs($user);

        $this->createPendingCase(['ticket_number' => 'T-4001']);
        $this->createPendingCase(['ticket_number' => 'T-4002']);
        $returned = $this->createPendingCase(['ticket_number' => 'T-4003', 'status' => CaseStatus::returned]);
        CaseReturn::create([
            'case_id' => $returned->id,
            'returned_to_station' => Station::practical,
            'note' => 'ملاحظة',
            'returned_by' => $user->id,
            'assigned_to' => $user->id,
        ]);

        $component = Livewire::test(PracticalPendingCases::class);

        $this->assertSame(['pending' => 2, 'returned' => 1], $component->viewData('summary'));
    }

    public function test_queue_shows_the_next_action_for_each_case_state(): void
    {
        $user = $this->createPracticalUser();
        $this->actingAs($user);

        $returned = $this->createPendingCase(['ticket_number' => 'T-6001', 'status' => CaseStatus::returned]);
        CaseReturn::create([
            'case_id' => $returned->id,
            'returned_to_station' => Station::practical,
            'note' => 'ملاحظة',
            'returned_by' => $user->id,
            'assigned_to' => $user->id,
        ]);

        $noPhoto = $this->createPendingCase(['ticket_number' => 'T-6002']);

        $unsigned = $this->createPendingCase(['ticket_number' => 'T-6003']);
        app(StoreCaseDocument::class)->handle(
            $unsigned,
            Station::practical,
            'practical_photo',
            UploadedFile::fake()->image('practical.png'),
            $user->id,
        );
        app(SaveEvaluation::class)->handle($unsigned, $this->validScores());

        $signed = $this->createPendingCase(['ticket_number' => 'T-6004']);
        app(StoreCaseDocument::class)->handle(
            $signed,
            Station::practical,
            'practical_photo',
            UploadedFile::fake()->image('practical.png'),
            $user->id,
        );
        app(SaveEvaluation::class)->handle($signed, $this->validScores());
        app(SignEvaluation::class)->handle($signed, self::PNG_SIGNATURE, self::PNG_SIGNATURE);

        Livewire::test(PracticalPendingCases::class)
            ->assertSee('إعادة المعالجة بعد الإرجاع')
            ->assertSee('التقاط صورة العملي')
            ->assertSee('إكمال التوقيع على التقييم')
            ->assertSee('التقدم للمحطة التالية');
    }

    public function test_pending_cases_are_limited_to_one_page(): void
    {
        for ($index = 1; $index <= 26; $index++) {
            $this->createPendingCase([
                'ticket_number' => sprintf('PAGED-T-%02d', $index),
                'passport_number' => sprintf('PAGED-P-%02d', $index),
            ]);
        }

        $page = PendingPracticalCases::paginate();

        $this->assertSame(25, $page->count());
        $this->assertSame(26, $page->total());
    }
}

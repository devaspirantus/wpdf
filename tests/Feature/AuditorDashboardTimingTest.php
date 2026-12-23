<?php

namespace Tests\Feature;

use App\Actions\ReturnCase;
use App\Actions\SaveEvaluation;
use App\Actions\SignEvaluation;
use App\Actions\StoreCaseDocument;
use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Livewire\AuditorCases;
use App\Livewire\AuditorReturns;
use App\Models\User;
use App\Models\WorkerCase;
use Carbon\Carbon;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class AuditorDashboardTimingTest extends TestCase
{
    use RefreshDatabase;

    private User $reviewer;

    private function actingAsAuditor(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'auditor']));
    }

    private function reviewUser(): User
    {
        return $this->reviewer ??= User::factory()->create(['role' => 'review']);
    }

    private function makeCase(string $ticket, string $name): WorkerCase
    {
        return WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => $name,
            'passport_number' => 'P'.$ticket,
            'ticket_number' => $ticket,
            'status' => CaseStatus::review,
        ]);
    }

    /**
     * @param  Closure():  void  $step
     */
    private function at(Carbon $at, Closure $step): mixed
    {
        Carbon::setTestNow($at);

        try {
            return $step();
        } finally {
            Carbon::setTestNow();
        }
    }

    private function signEvaluation(WorkerCase $case): void
    {
        app(SaveEvaluation::class)->handle($case, array_fill(1, 13, 3));
        $signature = 'data:image/png;base64,'.base64_encode('signature-bytes');
        app(SignEvaluation::class)->handle($case, $signature, $signature);
    }

    public function test_auditor_cases_table_shows_registration_start_station_timing_user_and_duration(): void
    {
        $this->actingAsAuditor();
        $reviewer = $this->reviewUser();
        $theoryCapturer = User::factory()->create(['role' => 'theory', 'name' => 'عامل المختبر النظري']);
        $practicalCapturer = User::factory()->create(['role' => 'practical', 'name' => 'عامل المختبر العملي']);

        $case = $this->at(Carbon::parse('2026-07-01 09:00:00'), fn () => $this->makeCase('T-8001', 'أحمد محمود'));
        $store = app(StoreCaseDocument::class);

        $this->at(Carbon::parse('2026-07-01 10:00:00'), fn () => $store->handle(
            $case, Station::reception, 'worker_photo', UploadedFile::fake()->image('worker.png'), $reviewer->id,
        ));
        $this->at(Carbon::parse('2026-07-01 10:30:00'), fn () => $store->handle(
            $case, Station::theory, 'theory_photo', UploadedFile::fake()->image('theory.png'), $theoryCapturer->id,
        ));
        $this->at(Carbon::parse('2026-07-01 11:30:00'), fn () => $store->handle(
            $case, Station::practical, 'practical_photo', UploadedFile::fake()->image('practical.png'), $practicalCapturer->id,
        ));
        $this->at(Carbon::parse('2026-07-01 12:30:00'), fn () => $this->signEvaluation($case));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('بداية التسجيل')
            ->assertSee('توقيت المحطات')
            ->assertSee('المستخدم')
            ->assertSee('المدة')
            ->assertSee('أحمد محمود')
            // Registration start (created_at) and per-station timestamps.
            ->assertSee('01/07/2026 09:00')
            ->assertSee('01/07/2026 10:30')
            ->assertSee('01/07/2026 11:30')
            // Review step anchor (evaluation signature).
            ->assertSee('01/07/2026 12:30')
            // Each stage shows its responsible uploader.
            ->assertSee('عامل المختبر النظري')
            ->assertSee('عامل المختبر العملي')
            ->assertSee($reviewer->name)
            // Reception spans case registration (09:00) -> theory doc (10:30) = 1h30m.
            ->assertSee('1 س 30 د')
            // Theory(10:30) -> practical(11:30) = 1h.
            ->assertSee('1 س 0 د');
    }

    public function test_auditor_cases_table_shows_empty_state_for_a_casewithout_any_documents(): void
    {
        $this->actingAsAuditor();

        $this->makeCase('T-8002', 'سعيد بدون مستندات');

        Livewire::test(AuditorCases::class)
            ->assertOk()
            ->assertSee('سعيد بدون مستندات')
            ->assertSee('—');
    }

    public function test_auditor_returns_section_lists_the_return_history(): void
    {
        $this->actingAsAuditor();
        $reviewer = $this->reviewUser();
        $practicalOperator = User::factory()->create(['role' => 'practical', 'name' => 'موظف المختبر العملي']);
        $case = $this->makeCase('T-8003', 'عامل ذو إرجاع');

        $store = app(StoreCaseDocument::class);
        $store->handle($case, Station::practical, 'practical_photo', UploadedFile::fake()->image('p.png'), $practicalOperator->id);
        $this->signEvaluation($case);
        app(ReturnCase::class)->handle($case, Station::practical, 'إعادة التقاط الصورة', $reviewer->id);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('سجل الإرجاعات')
            ->assertSee('عامل ذو إرجاع')
            ->assertSee('T-8003')
            ->assertSee('المختبر العملي')
            // Returned-to employee (designated assignee).
            ->assertSee('موظف المختبر العملي')
            // Reason note.
            ->assertSee('إعادة التقاط الصورة')
            // Returner.
            ->assertSee($reviewer->name);
    }

    public function test_auditor_returns_section_shows_an_empty_state(): void
    {
        $this->actingAsAuditor();

        Livewire::test(AuditorReturns::class)
            ->assertSee('لا توجد إرجاعات مسجلة.');

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('لا توجد إرجاعات مسجلة.');
    }

    public function test_non_auditor_dashboard_does_not_show_the_returns_section(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'theory']));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('سجل الإرجاعات');
    }

    public function test_auditor_cases_status_filter_accepts_valid_and_rejects_invalid_values(): void
    {
        $this->actingAsAuditor();
        $review = $this->makeCase('T-8100', 'عامل مراجعة');
        $this->makeCase('T-8101', 'عامل آخر')->forceFill(['status' => CaseStatus::cancelled])->save();

        $component = Livewire::test(AuditorCases::class);

        // A legitimate change from the status dropdown must be accepted (the
        // property used to be #[Locked], making the dropdown a hard 500).
        $component->set('status', 'review');
        $component->assertSet('status', 'review');
        $component->assertSee('عامل مراجعة');
        $component->assertDontSee('عامل آخر');
        $component->assertHasNoErrors();
        $this->assertSame(CaseStatus::review, $review->fresh()->status);

        // A forged value is ignored and flagged.
        $component->set('status', 'bogus');
        $component->assertSet('status', null);
        $component->assertHasErrors('status');
    }
}

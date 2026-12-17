<?php

namespace Tests\Feature;

use App\Actions\StoreCaseDocument;
use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Exceptions\IncompleteStationException;
use App\Models\User;
use App\Models\WorkerCase;
use App\Services\CaseStateMachine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use LogicException;
use Tests\TestCase;

class CaseStateMachineTest extends TestCase
{
    use RefreshDatabase;

    private WorkerCase $case;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->case = WorkerCase::create([
            'occupation' => 'فني صيانة كهربائية',
            'full_name' => 'محمود علي',
            'passport_number' => 'P1234567',
            'ticket_number' => 'T-1001',
            'status' => CaseStatus::reception,
        ]);
    }

    private function storeReceptionDocuments(): void
    {
        $store = app(StoreCaseDocument::class);

        foreach (['worker_photo', 'passport', 'ticket'] as $type) {
            $store->handle($this->case, Station::reception, $type, UploadedFile::fake()->image('doc.png'), $this->user->id);
        }
    }

    public function test_advance_moves_a_complete_reception_case_to_theory(): void
    {
        $this->storeReceptionDocuments();

        $advanced = app(CaseStateMachine::class)->advance($this->case);

        $this->assertSame(CaseStatus::theory, $advanced->status);
        $this->assertDatabaseHas('worker_cases', [
            'id' => $this->case->id,
            'status' => CaseStatus::theory->value,
        ]);
    }

    public function test_advance_is_rejected_server_side_when_documents_are_missing(): void
    {
        $this->storeReceptionDocument('worker_photo');
        $this->storeReceptionDocument('passport');

        try {
            app(CaseStateMachine::class)->advance($this->case);
            $this->fail('IncompleteStationException was not thrown');
        } catch (IncompleteStationException $e) {
            $this->assertSame($this->case->id, $e->case->id);
            $this->assertSame(Station::reception, $e->station);
            $this->assertSame(['صورة التذكرة'], $e->missing);
            $this->assertSame('المحطة الاستقبال غير مكتملة: صورة التذكرة', $e->getMessage());
        }

        $this->assertSame(CaseStatus::reception, $this->case->fresh()->status);
    }

    public function test_advance_rejects_a_case_without_status(): void
    {
        $this->case->update(['status' => null]);

        $this->expectException(LogicException::class);

        app(CaseStateMachine::class)->advance($this->case);
    }

    public function test_advance_rejects_a_terminal_case(): void
    {
        $this->case->update(['status' => CaseStatus::completed]);

        $this->expectException(LogicException::class);

        app(CaseStateMachine::class)->advance($this->case);
    }

    public function test_complete_moves_a_review_case_to_completed(): void
    {
        $this->case->update(['status' => CaseStatus::review]);

        $completed = app(CaseStateMachine::class)->complete($this->case);

        $this->assertSame(CaseStatus::completed, $completed->status);
        $this->assertDatabaseHas('worker_cases', [
            'id' => $this->case->id,
            'status' => CaseStatus::completed->value,
        ]);
    }

    public function test_complete_rejects_a_case_that_is_not_in_review(): void
    {
        $this->expectException(LogicException::class);

        app(CaseStateMachine::class)->complete($this->case);
    }

    public function test_next_station_returns_the_correct_status_for_each_station(): void
    {
        $machine = app(CaseStateMachine::class);

        $this->assertSame(CaseStatus::theory, $machine->nextStation($this->case, Station::reception));
        $this->assertSame(CaseStatus::practical, $machine->nextStation($this->case, Station::theory));
        $this->assertSame(CaseStatus::review, $machine->nextStation($this->case, Station::practical));

        $this->expectException(LogicException::class);

        $machine->nextStation($this->case, Station::review);
    }

    public function test_theory_only_skips_pactical_and_moves_to_review(): void
    {
        $this->case->update(['has_theory' => true, 'has_practical' => false]);

        $this->assertSame(CaseStatus::review, app(CaseStateMachine::class)->nextStation($this->case, Station::theory));
    }

    public function test_pactical_only_skips_theory_and_moves_to_pactical(): void
    {
        $this->case->update(['has_theory' => false, 'has_practical' => true]);

        $this->assertSame(CaseStatus::practical, app(CaseStateMachine::class)->nextStation($this->case, Station::reception));
    }

    public function test_no_planned_station_after_pactical_moves_to_review(): void
    {
        $this->case->update(['has_practical' => false]);

        $this->assertSame(CaseStatus::review, app(CaseStateMachine::class)->nextStation($this->case, Station::practical));
    }

    public function test_next_station_throws_when_no_station_is_planned(): void
    {
        $this->case->update(['has_theory' => false, 'has_practical' => false]);

        $this->expectException(LogicException::class);

        app(CaseStateMachine::class)->nextStation($this->case, Station::reception);
    }

    private function storeReceptionDocument(string $type): void
    {
        app(StoreCaseDocument::class)->handle(
            $this->case,
            Station::reception,
            $type,
            UploadedFile::fake()->image($type.'.png'),
            $this->user->id,
        );
    }
}

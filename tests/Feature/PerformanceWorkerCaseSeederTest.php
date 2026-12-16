<?php

namespace Tests\Feature;

use App\Enums\CaseStatus;
use App\Models\Branch;
use App\Models\Profession;
use App\Models\WorkerCase;
use Database\Seeders\PerformanceWorkerCaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class PerformanceWorkerCaseSeederTest extends TestCase
{
    use RefreshDatabase;

    private function hqBranchId(): int
    {
        return (int) Branch::query()->where('name', 'المقر الرئيسي')->value('id');
    }

    public function test_it_creates_the_requested_number_of_cases_in_each_station(): void
    {
        Profession::factory()
            ->branch($this->hqBranchId())
            ->create(['name' => 'مهنة الأداء']);

        (new PerformanceWorkerCaseSeeder(3, 2))->setContainer(app())->run();

        foreach ([CaseStatus::reception, CaseStatus::theory, CaseStatus::practical, CaseStatus::review] as $status) {
            $this->assertSame(3, WorkerCase::query()->where('status', $status)->count());
        }

        $this->assertSame(12, WorkerCase::query()
            ->where('ticket_number', 'like', PerformanceWorkerCaseSeeder::TICKET_PREFIX.'%')
            ->count());
        $this->assertSame(
            12,
            WorkerCase::query()
                ->where('ticket_number', 'like', PerformanceWorkerCaseSeeder::TICKET_PREFIX.'%')
                ->distinct()
                ->count('passport_number'),
        );
    }

    public function test_rerunning_replaces_only_performance_cases(): void
    {
        Profession::factory()
            ->branch($this->hqBranchId())
            ->create(['name' => 'مهنة الأداء']);
        $realCase = WorkerCase::query()->create([
            'full_name' => 'عامل حقيقي',
            'branch_id' => $this->hqBranchId(),
            'occupation' => 'مهنة الأداء',
            'passport_number' => 'REAL-PASSPORT',
            'ticket_number' => 'REAL-TICKET',
            'status' => CaseStatus::reception,
        ]);

        $seeder = (new PerformanceWorkerCaseSeeder(2, 1))->setContainer(app());
        $seeder->run();
        $seeder->run();

        $this->assertDatabaseHas('worker_cases', [
            'id' => $realCase->id,
            'ticket_number' => 'REAL-TICKET',
        ]);
        $this->assertSame(8, WorkerCase::query()
            ->where('ticket_number', 'like', PerformanceWorkerCaseSeeder::TICKET_PREFIX.'%')
            ->count());
        $this->assertSame(9, WorkerCase::query()->count());
    }

    public function test_it_requires_an_existing_profession(): void
    {
        Profession::query()->delete();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Create at least one profession');

        (new PerformanceWorkerCaseSeeder(1, 1))->setContainer(app())->run();
    }
}

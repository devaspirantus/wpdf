<?php

namespace Database\Seeders;

use App\Enums\CaseStatus;
use App\Models\Profession;
use DateTimeImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PerformanceWorkerCaseSeeder extends Seeder
{
    public const TICKET_PREFIX = 'PERF-SEED-';

    private const DEFAULT_CASES_PER_STATUS = 10_000;

    private const INSERT_CHUNK_SIZE = 1_000;

    /** @var list<CaseStatus> */
    private const STATUSES = [
        CaseStatus::reception,
        CaseStatus::theory,
        CaseStatus::practical,
        CaseStatus::review,
    ];

    /** @var list<string> */
    private const FIRST_NAMES = [
        'أحمد',
        'محمد',
        'علي',
        'عمر',
        'خالد',
        'سعيد',
        'يوسف',
        'عبدالله',
        'حسن',
        'إبراهيم',
    ];

    /** @var list<string> */
    private const FAMILY_NAMES = [
        'الشمري',
        'العتيبي',
        'الحربي',
        'القحطاني',
        'الغامدي',
        'الدوسري',
        'الزهراني',
        'المطيري',
        'الحمدان',
        'الأنصاري',
    ];

    public function __construct(
        private readonly int $casesPerStatus = self::DEFAULT_CASES_PER_STATUS,
        private readonly int $insertChunkSize = self::INSERT_CHUNK_SIZE,
    ) {}

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if ($this->casesPerStatus < 1 || $this->insertChunkSize < 1) {
            throw new RuntimeException('Performance seeding requires positive case and chunk counts.');
        }

        $occupations = Profession::query()->orderBy('id')->limit(20)->pluck('name')->all();

        if ($occupations === []) {
            throw new RuntimeException('Create at least one profession before running the performance seeder.');
        }

        DB::transaction(function () use ($occupations): void {
            $this->performanceCases()->delete();

            $baseTimestamp = now()->subDays(60);

            foreach (self::STATUSES as $status) {
                $this->insertStatusCases($status, $occupations, $baseTimestamp->toDateTimeImmutable());
            }
        });

        $this->command?->info(sprintf(
            'Created %s performance worker cases (%s in each station).',
            number_format($this->casesPerStatus * count(self::STATUSES)),
            number_format($this->casesPerStatus),
        ));
        $this->command?->warn('Performance tickets use the PERF-SEED- prefix and are replaced on rerun.');
    }

    private function performanceCases(): Builder
    {
        return DB::table('worker_cases')->where('ticket_number', 'like', self::TICKET_PREFIX.'%');
    }

    /**
     * @param  list<string>  $occupations
     */
    private function insertStatusCases(CaseStatus $status, array $occupations, DateTimeImmutable $baseTimestamp): void
    {
        $rows = [];
        $occupationCount = count($occupations);

        for ($sequence = 1; $sequence <= $this->casesPerStatus; $sequence++) {
            $ticketSuffix = sprintf('%s-%05d', $status->value, $sequence);
            $timestamp = $baseTimestamp->modify(sprintf('+%d minutes', $sequence));

            $rows[] = [
                'full_name' => sprintf(
                    '%s %s',
                    self::FIRST_NAMES[($sequence - 1) % count(self::FIRST_NAMES)],
                    self::FAMILY_NAMES[intdiv($sequence - 1, count(self::FIRST_NAMES)) % count(self::FAMILY_NAMES)],
                ),
                'occupation' => $occupations[($sequence - 1) % $occupationCount],
                'passport_number' => sprintf('PERF-P-%s-%05d', strtoupper(substr($status->value, 0, 3)), $sequence),
                'ticket_number' => self::TICKET_PREFIX.$ticketSuffix,
                'status' => $status->value,
                'has_theory' => true,
                'has_practical' => true,
                'evaluation_template_id' => null,
                'evaluation_template_snapshot' => null,
                'created_at' => $timestamp->format('Y-m-d H:i:s'),
                'updated_at' => $timestamp->format('Y-m-d H:i:s'),
            ];

            if (count($rows) === $this->insertChunkSize) {
                DB::table('worker_cases')->insert($rows);
                $rows = [];
            }
        }

        if ($rows !== []) {
            DB::table('worker_cases')->insert($rows);
        }
    }
}

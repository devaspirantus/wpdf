<?php

namespace App\Services;

use App\Enums\Station;
use App\Models\TaskCard;
use App\Models\WorkerCase;
use Illuminate\Support\Facades\DB;

class StationCompletion
{
    /**
     * @return array<string, string>
     */
    public static function photoLabels(): array
    {
        return [
            'worker_photo' => 'صورة العامل',
            'passport' => 'صورة جواز السفر',
            'ticket' => 'صورة التذكرة',
            'theory_photo' => 'صورة الاختبار النظري',
            'practical_photo' => 'صورة الاختبار العملي',
        ];
    }

    public static function labelForPhotoType(string $type): ?string
    {
        return static::photoLabels()[$type] ?? null;
    }

    /**
     * @param  list<string>  $types
     * @return list<string>
     */
    public static function labelsForTypes(array $types): array
    {
        return array_values(array_filter(array_map(
            fn (string $type) => static::labelForPhotoType($type),
            $types,
        )));
    }

    /**
     * @return list<array{label: string, met: bool}>
     */
    public function requirements(WorkerCase $case, Station $station): array
    {
        if (! $this->isPlanned($case, $station)) {
            return [];
        }

        return match ($station) {
            Station::reception => $this->receptionRequirements($case),
            Station::theory => [
                ['label' => 'صورة الاختبار النظري', 'met' => $this->hasDocument($case, $station, 'theory_photo')],
            ],
            Station::practical => $this->practicalRequirements($case),
            Station::review => [],
        };
    }

    /**
     * @return list<string>
     */
    public function missing(WorkerCase $case, Station $station): array
    {
        return array_values(array_map(
            fn (array $requirement) => $requirement['label'],
            array_filter($this->requirements($case, $station), fn (array $requirement) => ! $requirement['met']),
        ));
    }

    public function isComplete(WorkerCase $case, Station $station): bool
    {
        return $this->missing($case, $station) === [];
    }

    /**
     * @return list<array{label: string, met: bool}>
     */
    private function receptionRequirements(WorkerCase $case): array
    {
        return [
            ['label' => 'اسم العامل', 'met' => filled($case->full_name)],
            ['label' => 'رقم الجواز', 'met' => filled($case->passport_number)],
            ['label' => 'رقم التذكرة', 'met' => filled($case->ticket_number)],
            ['label' => 'صورة العامل', 'met' => $this->hasDocument($case, Station::reception, 'worker_photo')],
            ['label' => 'صورة جواز السفر', 'met' => $this->hasDocument($case, Station::reception, 'passport')],
            ['label' => 'صورة التذكرة', 'met' => $this->hasDocument($case, Station::reception, 'ticket')],
        ];
    }

    /**
     * @return list<array{label: string, met: bool}>
     */
    private function practicalRequirements(WorkerCase $case): array
    {
        $evaluation = $case->evaluation()->first();

        $requirements = [
            ['label' => 'صورة الاختبار العملي', 'met' => $this->hasDocument($case, Station::practical, 'practical_photo')],
            ['label' => 'نموذج التقييم', 'met' => $evaluation !== null],
        ];

        if ($this->occupationHasTaskCards($case)) {
            $requirements[] = ['label' => 'بطاقة المهمة المختارة', 'met' => $evaluation !== null && $evaluation->task_card_id !== null];
        }

        $requirements[] = ['label' => 'التوقيعان على النموذج', 'met' => $evaluation !== null && $evaluation->signed_at !== null];

        return $requirements;
    }

    private function occupationHasTaskCards(WorkerCase $case): bool
    {
        return TaskCard::query()
            ->whereIn(
                'id',
                DB::table('task_card_professions')
                    ->select('task_card_id')
                    ->where('profession', $case->occupation),
            )
            ->exists();
    }

    private function isPlanned(WorkerCase $case, Station $station): bool
    {
        return match ($station) {
            Station::theory => (bool) $case->has_theory,
            Station::practical => (bool) $case->has_practical,
            Station::reception, Station::review => true,
        };
    }

    private function hasDocument(WorkerCase $case, Station $station, string $type): bool
    {
        return $case->documents()
            ->where('station', $station)
            ->where('type', $type)
            ->exists();
    }
}

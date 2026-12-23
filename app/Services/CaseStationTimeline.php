<?php

namespace App\Services;

use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Models\WorkerCase;
use Carbon\CarbonInterface;

class CaseStationTimeline
{
    /**
     * Derive a per-station timeline for a worker case.
     *
     * Stations do not record explicit enter/exit times, so every milestone is
     * approximated from real data: each lab's first document `created_at` (and
     * its uploader) is the station's timestamp; the data-review step is
     * anchored to the evaluation signature. A stage's duration is the gap from
     * its start (registration for reception, its own timestamp otherwise) to
     * the next stage's start. The last stage has no following milestone, so its
     * duration is left empty.
     *
     * @return array{start: CarbonInterface, stations: list<array{key: string, label: string, at: ?CarbonInterface, user: ?string, seconds: ?int}>}
     */
    public function timeline(WorkerCase $case): array
    {
        $start = $case->created_at;

        $documents = $case->relationLoaded('documents')
            ? $case->documents
            : $case->documents()->with('creator')->get();

        $evaluation = $case->relationLoaded('evaluation')
            ? $case->evaluation
            : $case->evaluation()->first();

        $entries = [];

        foreach ([Station::reception, Station::theory, Station::practical] as $station) {
            $first = $documents
                ->filter(fn ($document) => $document->station === $station)
                ->sortBy('created_at')
                ->first();

            $entries[$station->value] = [
                // Registration happens at reception, so that stage runs from
                // the case start even before any document is stored.
                'at' => $station === Station::reception ? $start : $first?->created_at,
                'user' => $first?->creator?->name,
            ];
        }

        $entries[Station::review->value] = [
            'at' => $evaluation?->signed_at,
            'user' => $evaluation?->evaluator_name,
        ];

        $order = [Station::reception];

        if ((bool) $case->has_theory) {
            $order[] = Station::theory;
        }

        if ((bool) $case->has_practical) {
            $order[] = Station::practical;
        }

        if ($this->reachedReview($case)) {
            $order[] = Station::review;
        }

        $total = count($order);
        $stations = [];

        for ($index = 0; $index < $total; $index++) {
            $station = $order[$index];
            $entry = $entries[$station->value];
            $startOfThis = $index === 0 ? $start : $entry['at'];

            $seconds = null;

            if ($index + 1 < $total) {
                $nextStart = $entries[$order[$index + 1]->value]['at'];

                if ($startOfThis !== null && $nextStart !== null) {
                    $seconds = $startOfThis->diffInSeconds($nextStart);
                }
            }

            $stations[] = [
                'key' => $station->value,
                'label' => $station->arabicName(),
                'at' => $entry['at'],
                'user' => $entry['user'],
                'seconds' => $seconds,
            ];
        }

        return ['start' => $start, 'stations' => $stations];
    }

    public static function formatAt(?CarbonInterface $at): string
    {
        return $at?->format('d/m/Y H:i') ?? '—';
    }

    /**
     * Human-readable Arabic duration from whole seconds.
     *
     * @return string "—" when the gap is unknown
     */
    public static function formatDuration(?int $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }

        $totalMinutes = intdiv($seconds, 60);
        $hours = intdiv($totalMinutes, 60);
        $minutes = $totalMinutes % 60;

        if ($hours > 0) {
            return $hours.' س '.$minutes.' د';
        }

        if ($minutes > 0) {
            return $minutes.' د';
        }

        return ($seconds % 60).' ث';
    }

    /**
     * @param  list<Station>  $order
     */
    private function reachedReview(WorkerCase $case): bool
    {
        return in_array(
            $case->status,
            [CaseStatus::review, CaseStatus::completed, CaseStatus::returned],
            true,
        );
    }
}

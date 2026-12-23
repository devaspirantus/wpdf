<?php

namespace App\Actions;

use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Models\CaseReturn;
use App\Models\WorkerCase;
use App\Services\CaseStateMachine;
use Illuminate\Support\Facades\DB;
use LogicException;

class ReturnCase
{
    public function __construct(
        private readonly CaseStateMachine $stateMachine,
    ) {}

    public function handle(WorkerCase $case, Station $station, string $note, int $userId): CaseReturn
    {
        $note = trim($note);

        if ($note === '') {
            throw new LogicException('ملاحظة الإرجاع مطلوبة');
        }

        if ($station === Station::review) {
            throw new LogicException('لا يمكن إرجاع الحالة إلى محطة المراجعة');
        }

        if ($case->status !== CaseStatus::review) {
            throw new LogicException('يمكن الإرجاع فقط من محطة المراجعة');
        }

        return DB::transaction(function () use ($case, $station, $note, $userId) {
            $this->stateMachine->returnTo($case->fresh(), $station);

            // The case goes back to the employee who handled it at that
            // station — the one who captured the station's photo — so the
            // return is addressed to a specific person, not any operator.
            $assignedTo = $this->stationOwnerId($case, $station);

            $return = CaseReturn::create([
                'case_id' => $case->id,
                'returned_to_station' => $station,
                'note' => $note,
                'returned_by' => $userId,
                'assigned_to' => $assignedTo,
            ]);

            if ($station === Station::reception) {
                $case->documents()
                    ->where('station', Station::reception)
                    ->delete();
            } elseif ($station === Station::theory) {
                $case->documents()
                    ->where('station', Station::theory)
                    ->delete();
            } elseif ($station === Station::practical) {
                $case->documents()
                    ->where('station', Station::practical)
                    ->delete();
            }

            if ($station === Station::practical) {
                $evaluation = $case->evaluation()->first();

                if ($evaluation !== null) {
                    $evaluation->evaluator_signature = null;
                    $evaluation->worker_signature = null;
                    $evaluation->signed_at = null;
                    $evaluation->task_card_id = null;
                    $evaluation->save();
                }
            }

            return $return;
        });
    }

    /**
     * The employee who handled the case at the given station, identified by
     * the creator of that station's photo document. Returns null for
     * reception (not owner-scoped) or when no owner can be determined, in
     * which case the case is visible to overseeing roles only.
     */
    private function stationOwnerId(WorkerCase $case, Station $station): ?int
    {
        $documentType = match ($station) {
            Station::theory => 'theory_photo',
            Station::practical => 'practical_photo',
            default => null,
        };

        if ($documentType === null) {
            return null;
        }

        return $case->documents()
            ->where('station', $station)
            ->where('type', $documentType)
            ->latest('created_at')
            ->value('created_by');
    }
}

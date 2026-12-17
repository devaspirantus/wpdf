<?php

namespace App\Services;

use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Exceptions\IncompleteStationException;
use App\Models\WorkerCase;
use LogicException;

class CaseStateMachine
{
    public function __construct(
        private readonly StationCompletion $stationCompletion,
    ) {}

    public function advance(WorkerCase $case): WorkerCase
    {
        $case = $case->fresh();

        if ($case->status === CaseStatus::review) {
            throw new LogicException('تم إرسال الملف إلى رفع البيانات ولا يمكن المتابعة من المحطة السابقة');
        }

        if ($case->status === CaseStatus::returned) {
            throw new LogicException('الملف مُرجع ويجب اكتمال التصحيح وإعادة الإرسال للمراجعة');
        }

        $station = $case->status !== null ? Station::tryFrom($case->status->value) : null;

        if ($station === null) {
            throw new LogicException('الحالة ليست في محطة يمكن التقدّم منها');
        }

        $missing = $this->stationCompletion->missing($case, $station);

        if ($missing !== []) {
            throw new IncompleteStationException($case, $station, $missing);
        }

        $next = $this->nextStation($case, $station);

        $case->update(['status' => $next->value]);

        return $case->fresh();
    }

    public function nextStation(WorkerCase $case, Station $station): CaseStatus
    {
        $candidates = match ($station) {
            Station::reception => [Station::theory, Station::practical],
            Station::theory => [Station::practical],
            Station::practical => [],
            Station::review => [],
        };

        foreach ($candidates as $candidate) {
            if ($this->isPlanned($case, $candidate)) {
                return CaseStatus::from($candidate->value);
            }
        }

        if ($station === Station::review) {
            throw new LogicException('لم تعد هناك محطات تالية بعد المراجعة');
        }

        if (! (bool) $case->has_theory && ! (bool) $case->has_practical) {
            throw new LogicException('لا توجد محطة تالية مخططة لهذا الملف');
        }

        return CaseStatus::review;
    }

    public function isPlanned(WorkerCase $case, Station $station): bool
    {
        return match ($station) {
            Station::theory => (bool) $case->has_theory,
            Station::practical => (bool) $case->has_practical,
            Station::reception, Station::review => true,
        };
    }

    public function complete(WorkerCase $case): WorkerCase
    {
        $case = $case->fresh();

        if ($case->status !== CaseStatus::review) {
            throw new LogicException('يمكن إكمال الحالة فقط من محطة المراجعة');
        }

        $case->update(['status' => CaseStatus::completed->value]);

        return $case->fresh();
    }

    public function returnTo(WorkerCase $case, Station $station): WorkerCase
    {
        $case = $case->fresh();

        if ($case->status !== CaseStatus::review) {
            throw new LogicException('يمكن الإرجاع فقط من محطة المراجعة');
        }

        if ($station === Station::review) {
            throw new LogicException('لا يمكن إرجاع الحالة إلى محطة المراجعة');
        }

        if (! $this->isPlanned($case, $station)) {
            throw new LogicException('لا يمكن إرجاع الملف إلى محطة غير مطلوبة لهذا العامل');
        }

        $case->update(['status' => CaseStatus::returned->value]);

        return $case->fresh();
    }

    public function resubmitToReview(WorkerCase $case): WorkerCase
    {
        $case = $case->fresh();

        if ($case->status !== CaseStatus::returned) {
            throw new LogicException('يمكن إعادة الإرسال للمراجعة فقط من حالة مُرجع');
        }

        $case->update(['status' => CaseStatus::review->value]);

        return $case->fresh();
    }
}

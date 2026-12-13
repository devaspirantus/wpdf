<?php

namespace App\Services;

use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Models\WorkerCase;

class CaseStationAccess
{
    public static function isAtStation(WorkerCase $case, Station $station): bool
    {
        if ($case->status === CaseStatus::from($station->value)) {
            return true;
        }

        return $case->status === CaseStatus::returned
            && $case->returnedToStation() === $station;
    }
}

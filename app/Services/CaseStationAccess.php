<?php

namespace App\Services;

use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Models\User;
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

    /**
     * Whether the user may open (view or modify) this case at the station.
     *
     * Admin and auditor open any case. A station operator opens their own
     * in-progress cases freely; a case returned to a station is opened only
     * by the employee it was assigned to (or by overseeing roles). A
     * returned case with no owner is invisible to the station operators.
     */
    public static function canOpen(?User $user, WorkerCase $case, Station $station): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->role?->allowsAllStations()) {
            return true;
        }

        if (! self::isAtStation($case, $station)) {
            return false;
        }

        if ($case->status !== CaseStatus::returned) {
            return true;
        }

        $return = $case->activeReturn();

        if ($return === null) {
            return false;
        }

        return $return->assigned_to !== null && $return->assigned_to === $user->id;
    }
}

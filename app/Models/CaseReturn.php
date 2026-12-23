<?php

namespace App\Models;

use App\Enums\Station;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['case_id', 'returned_to_station', 'note', 'returned_by', 'assigned_to'])]
class CaseReturn extends Model
{
    const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'returned_to_station' => Station::class,
            'created_at' => 'datetime',
        ];
    }

    public function workerCase(): BelongsTo
    {
        return $this->belongsTo(WorkerCase::class, 'case_id');
    }

    public function returnedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Whether the user may process this returned case.
     *
     * The designated employee (the one who handled the case at that station)
     * and any role that oversees all stations (admin/auditor) may open it.
     * A return without a designated employee is visible to the overseeing
     * roles only — the station operator sees nothing.
     */
    public function canBeOpenedBy(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->role?->allowsAllStations()) {
            return true;
        }

        return $this->assigned_to !== null && $this->assigned_to === $user->id;
    }
}

<?php

namespace App\Queries;

use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Models\WorkerCase;
use App\Services\CaseBranchAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PendingReceptionCases
{
    public static function paginate(string $search = '', int $perPage = 25): LengthAwarePaginator
    {
        return static::query($search)->paginate($perPage, pageName: 'returnedCasesPage');
    }

    public static function count(string $search = ''): int
    {
        return static::query($search)->count();
    }

    /**
     * Cases returned to the reception station by the review station.
     *
     * @return Collection<int, WorkerCase>
     */
    public static function collection(string $search = ''): Collection
    {
        return static::query($search)->get();
    }

    private static function query(string $search = ''): Builder
    {
        $search = trim($search);

        return CaseBranchAccess::scope(WorkerCase::query())
            ->where('status', CaseStatus::returned)
            ->whereHas('latestReturn', fn ($q) => $q->where('returned_to_station', Station::reception))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('ticket_number', 'like', '%'.$search.'%')
                        ->orWhere('passport_number', 'like', '%'.$search.'%');
                });
            })
            ->with('latestReturn.returnedBy')
            ->withExists([
                'documents as has_reception_docs' => fn ($q) => $q->where('station', Station::reception),
            ])
            ->orderByDesc('created_at');
    }
}

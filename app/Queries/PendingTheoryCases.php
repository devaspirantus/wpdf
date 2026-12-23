<?php

namespace App\Queries;

use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Models\WorkerCase;
use App\Services\CaseBranchAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PendingTheoryCases
{
    public static function paginate(string $search = '', int $perPage = 25): LengthAwarePaginator
    {
        return static::query($search)->paginate($perPage);
    }

    /**
     * @return array{pending: int, returned: int}
     */
    public static function summary(string $search = ''): array
    {
        $isOverseeing = auth()->user()?->role?->allowsAllStations() ?? false;

        $query = static::baseQuery($search);

        return [
            'pending' => (clone $query)
                ->where('status', CaseStatus::theory)
                ->count(),
            'returned' => (clone $query)
                ->where('status', CaseStatus::returned)
                ->whereHas('latestReturn', function ($rq) use ($isOverseeing): void {
                    $rq->where('returned_to_station', Station::theory);

                    // A return without an owner is addressed to overseeing
                    // roles only — station operators see no such row.
                    if (! $isOverseeing) {
                        $rq->whereNotNull('assigned_to');
                    }
                })
                ->count(),
        ];
    }

    /**
     * Cases waiting at the theory lab: in-progress at theory, or returned to
     * theory. Every station operator sees returned cases with an owner (and
     * can open their own; the blade disables the button otherwise). A return
     * without an owner is visible to overseeing roles only.
     *
     * @return Collection<int, WorkerCase>
     */
    public static function collection(string $search = ''): Collection
    {
        return static::query($search)->get();
    }

    private static function baseQuery(string $search = ''): Builder
    {
        $search = trim($search);

        return CaseBranchAccess::scope(WorkerCase::query())
            ->where('has_theory', true)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('ticket_number', 'like', '%'.$search.'%')
                        ->orWhere('passport_number', 'like', '%'.$search.'%');
                });
            });
    }

    private static function query(string $search = ''): Builder
    {
        $isOverseeing = auth()->user()?->role?->allowsAllStations() ?? false;

        return static::baseQuery($search)
            ->where(function ($q) use ($isOverseeing) {
                $q->where('status', CaseStatus::theory)
                    ->orWhere(function ($rq) use ($isOverseeing) {
                        $rq->where('status', CaseStatus::returned)
                            ->whereHas('latestReturn', function ($rq2) use ($isOverseeing): void {
                                $rq2->where('returned_to_station', Station::theory);

                                if (! $isOverseeing) {
                                    $rq2->whereNotNull('assigned_to');
                                }
                            });
                    });
            })
            ->with('latestReturn.returnedBy')
            ->with('latestReturn.assignedTo')
            ->withExists([
                'documents as has_theory_photo' => function ($q) {
                    $q->where('station', Station::theory)
                        ->where('type', 'theory_photo');
                },
            ])
            ->orderByRaw('(status = ?) desc', [CaseStatus::returned->value])
            ->orderByDesc('created_at');
    }
}

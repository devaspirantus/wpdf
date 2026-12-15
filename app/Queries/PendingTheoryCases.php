<?php

namespace App\Queries;

use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Models\WorkerCase;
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
        $search = trim($search);

        $withSearch = fn (Builder $query): Builder => $query
            ->where('has_theory', true)
            ->when($search !== '', fn ($q) => $q->where(fn ($rq) => $rq
                ->where('full_name', 'like', '%'.$search.'%')
                ->orWhere('ticket_number', 'like', '%'.$search.'%')
                ->orWhere('passport_number', 'like', '%'.$search.'%')));

        return [
            'pending' => $withSearch(WorkerCase::query())
                ->where('status', CaseStatus::theory)
                ->count(),
            'returned' => $withSearch(WorkerCase::query())
                ->where('status', CaseStatus::returned)
                ->whereHas('latestReturn', fn ($rq) => $rq->where('returned_to_station', Station::theory))
                ->count(),
        ];
    }

    /**
     * Cases waiting at the theory lab: status is theory, or returned to theory.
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

        return WorkerCase::query()
            ->where('has_theory', true)
            ->where(function ($q) {
                $q->where('status', CaseStatus::theory)
                    ->orWhere(function ($rq) {
                        $rq->where('status', CaseStatus::returned)
                            ->whereHas('latestReturn', fn ($rq2) => $rq2->where('returned_to_station', Station::theory));
                    });
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('ticket_number', 'like', '%'.$search.'%')
                        ->orWhere('passport_number', 'like', '%'.$search.'%');
                });
            })
            ->with('latestReturn.returnedBy')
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

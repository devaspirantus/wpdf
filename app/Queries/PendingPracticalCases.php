<?php

namespace App\Queries;

use App\Enums\CaseStatus;
use App\Enums\Station;
use App\Models\WorkerCase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PendingPracticalCases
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
            ->where('has_practical', true)
            ->when($search !== '', fn ($q) => $q->where(fn ($rq) => $rq
                ->where('full_name', 'like', '%'.$search.'%')
                ->orWhere('ticket_number', 'like', '%'.$search.'%')
                ->orWhere('passport_number', 'like', '%'.$search.'%')));

        return [
            'pending' => $withSearch(WorkerCase::query())
                ->where('status', CaseStatus::practical)
                ->count(),
            'returned' => $withSearch(WorkerCase::query())
                ->where('status', CaseStatus::returned)
                ->whereHas('latestReturn', fn ($rq) => $rq->where('returned_to_station', Station::practical))
                ->count(),
        ];
    }

    /**
     * Cases waiting at the practical lab: status is practical, or returned to practical.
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
            ->where('has_practical', true)
            ->where(function ($q) {
                $q->where('status', CaseStatus::practical)
                    ->orWhere(function ($rq) {
                        $rq->where('status', CaseStatus::returned)
                            ->whereHas('latestReturn', fn ($rq2) => $rq2->where('returned_to_station', Station::practical));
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
                'documents as has_practical_photo' => function ($q) {
                    $q->where('station', Station::practical)
                        ->where('type', 'practical_photo');
                },
            ])
            ->with('evaluation')
            ->orderByRaw('(status = ?) desc', [CaseStatus::returned->value])
            ->orderByDesc('created_at');
    }
}

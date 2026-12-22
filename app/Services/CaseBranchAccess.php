<?php

namespace App\Services;

use App\Models\WorkerCase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CaseBranchAccess
{
    /**
     * Operators at branch-scoped stations may only see cases of their own
     * branch. Admins and auditors see every case regardless of branch.
     *
     * Users without a branch (cross-branch staff) see every case, because
     * the reception form lets them pick any branch when creating a case.
     */
    public static function scope(Builder $query, ?Model $user = null): Builder
    {
        $user ??= auth()->user();

        if ($user === null || $user->role?->allowsAllStations() || $user->branch_id === null) {
            return $query;
        }

        return $query->where('branch_id', $user->branch_id);
    }

    /**
     * Whether the user may open or act on the given case (null = no case).
     *
     * Users without a branch (cross-branch staff, e.g. admin) may access any
     * case; they are the ones who create and fill in cases from the
     * branch dropdown on the reception form.
     */
    public static function can(?Model $user, ?WorkerCase $case): bool
    {
        if ($user === null || $user->role?->allowsAllStations() || $case === null) {
            return true;
        }

        return $user->branch_id === null || $user->branch_id === $case->branch_id;
    }

    /**
     * Abort with 403 when a restricted user reaches a case of another branch
     * via a direct link or a stale Livewire state.
     */
    public static function assertCanAccess(?WorkerCase $case, ?Model $user = null): void
    {
        if (! static::can($user ?? auth()->user(), $case)) {
            abort(403, 'غير مصرح لك بالدخول لهذه الحالة');
        }
    }
}

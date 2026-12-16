<?php

namespace App\Actions;

use App\Enums\Role;
use App\Models\WorkerCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DeleteCase
{
    public function handle(int $id): void
    {
        if (auth()->user()?->role !== Role::admin) {
            abort(403, 'غير مصرح لك بحذف بيانات العامل');
        }

        $case = WorkerCase::query()->findOrFail($id);

        DB::transaction(function () use ($case): void {
            Storage::disk('local')->deleteDirectory("cases/{$case->id}");

            $case->documents()->delete();
            $case->stationVisits()->delete();
            $case->returns()->delete();
            $case->evaluation()->delete();
            $case->delete();
        });
    }
}

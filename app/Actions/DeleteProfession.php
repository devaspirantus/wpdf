<?php

namespace App\Actions;

use App\Models\Profession;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteProfession
{
    public function handle(int $id): void
    {
        $profession = Profession::query()->findOrFail($id);
        $branchIds = $profession->branches()->pluck('branches.id')->all();

        $hasCases = collect($branchIds)
            ->filter()
            ->contains(
                fn (int $branchId): bool => DB::table('worker_cases')
                    ->where('branch_id', $branchId)
                    ->where('occupation', $profession->name)
                    ->exists(),
            );

        if ($hasCases) {
            throw ValidationException::withMessages([
                'delete' => 'لا يمكن حذف المهنة لوجود ملفات عمال مرتبطة بها.',
            ]);
        }

        DB::transaction(function () use ($profession): void {
            DB::table('evaluation_template_professions')
                ->where('profession', $profession->name)
                ->delete();
            DB::table('task_card_professions')
                ->where('profession', $profession->name)
                ->delete();
            $profession->branches()->detach();
            $profession->delete();
        });
    }
}

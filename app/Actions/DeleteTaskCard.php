<?php

namespace App\Actions;

use App\Models\TaskCard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteTaskCard
{
    public function handle(int $id): void
    {
        $card = TaskCard::query()->findOrFail($id);

        $hasEvaluations = DB::table('evaluations')
            ->where('task_card_id', $card->id)
            ->exists();

        if ($hasEvaluations) {
            throw ValidationException::withMessages([
                'delete' => 'لا يمكن حذف البطاقة لوجود تقييمات مرتبطة بها.',
            ]);
        }

        DB::transaction(function () use ($card): void {
            DB::table('task_card_professions')->where('task_card_id', $card->id)->delete();
            $card->delete();
        });
    }
}

<?php

namespace App\Actions;

use App\Enums\Difficulty;
use App\Models\TaskCard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UpdateTaskCard
{
    /**
     * @param  list<string>  $professions
     */
    public function handle(int $id, string $equipment, string $scenario, string $steps, Difficulty $difficulty, array $professions): TaskCard
    {
        $card = TaskCard::query()->findOrFail($id);

        $validator = Validator::make([
            'equipment' => $equipment,
            'scenario' => $scenario,
            'steps' => $steps,
            'difficulty' => $difficulty->value,
            'professions' => $professions,
        ], [
            'equipment' => ['required', 'string', 'max:5000'],
            'scenario' => ['required', 'string', 'max:5000'],
            'steps' => ['required', 'string', 'max:5000'],
            'difficulty' => ['required', Rule::in(array_map(
                static fn (Difficulty $difficulty) => $difficulty->value,
                Difficulty::cases(),
            ))],
            'professions' => ['required', 'array', 'min:1'],
            'professions.*' => ['required', 'string', 'distinct', Rule::exists('professions', 'name')],
        ], [
            'required' => 'هذا الحقل مطلوب',
            'max' => 'تجاوزت القيمة الحد المسموح',
            'min' => 'يجب ربط البطاقة بمهنة واحدة على الأقل',
            'in' => 'مستوى الصعوبة غير صالح',
            'exists' => 'المهنة المحددة غير صحيحة',
            'distinct' => 'لا يمكن ربط المهنة بالبطاقة أكثر من مرة',
        ], [
            'equipment' => 'المعدات والأدوات والمستلزمات',
            'scenario' => 'الموقف',
            'steps' => 'الخطوات الرئيسية',
            'difficulty' => 'مستوى الصعوبة',
            'professions' => 'المهن المرتبطة',
        ]);

        if ($validator->fails()) {
            throw ValidationException::withMessages($validator->errors()->messages());
        }

        return DB::transaction(function () use ($card, $equipment, $scenario, $steps, $difficulty, $professions): TaskCard {
            $card->update([
                'equipment' => trim($equipment),
                'scenario' => trim($scenario),
                'steps' => trim($steps),
                'difficulty' => $difficulty,
            ]);

            DB::table('task_card_professions')->where('task_card_id', $card->id)->delete();
            DB::table('task_card_professions')->insert(
                array_map(
                    static fn (string $profession): array => [
                        'task_card_id' => $card->id,
                        'profession' => $profession,
                    ],
                    $professions,
                ),
            );

            return $card;
        });
    }
}

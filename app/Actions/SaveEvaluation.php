<?php

namespace App\Actions;

use App\Models\Evaluation;
use App\Models\TaskCard;
use App\Models\WorkerCase;
use App\Services\EvaluationTemplateData;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SaveEvaluation
{
    public const SECTIONS = [
        'فهم المشكلة وسير العملية' => [
            1 => 'أظهر فهماً لأهداف المهمة والغرض منها والعمل على تحقيقها',
            2 => 'استخدم الموارد المتاحة بفعالية لجمع المعلومات الضرورية',
            3 => 'اتبع جميع التعليمات',
            4 => 'أظهر مبادرة في إدارة الوقت لإكمال المهمة ضمن إطار مقبول',
            5 => 'اتبع التسلسل المنطقي وأدى المهام بالترتيب الصحيح',
        ],
        'الأمن والسلامة' => [
            6 => 'اختار معدات الحماية الشخصية المناسبة وارتداها قبل التنفيذ',
            7 => 'اتخذ جميع احتياطات السلامة أثناء الأداء',
            8 => 'تعامل مع المواد/الحاويات الخطرة بشكل آمن واتبع التخلص السليم',
            9 => 'أظهر وعياً بمحيطه والمخاطر على نفسه وعلى الآخرين',
        ],
        'الأدوات والمعدات' => [
            10 => 'أظهر الكفاءة في استخدام الأدوات والمعدات المناسبة',
            11 => 'أظهر فهماً للمبادئ الرئيسية وأجزائها لتحديد المشكلة الأساسية',
        ],
        'الصحة والنظافة' => [
            12 => 'حافظ على منطقة عمل نظيفة ومنظمة طوال المهمة',
            13 => 'سلّم جميع المعدات في حالة جيدة',
        ],
    ];

    public const SCALE = [
        0 => 'غير مؤدٍ',
        1 => 'ضعيف',
        2 => 'أقل من المتوسط',
        3 => 'مرضٍ',
        4 => 'جيد',
        5 => 'ممتاز',
    ];

    public function handle(WorkerCase $case, array $scores, ?int $taskCardId = null): Evaluation
    {
        return DB::transaction(function () use ($case, $scores, $taskCardId): Evaluation {
            $case = WorkerCase::query()->lockForUpdate()->findOrFail($case->id);
            $this->validate($case, $scores);
            $this->validateTaskCard($case, $taskCardId);

            $user = Auth::user();

            $this->ensureEvaluatable($case);

            return $case->evaluation()->updateOrCreate(['case_id' => $case->id], [
                'scores' => $scores,
                'task_card_id' => $taskCardId,
                'evaluator_name' => $user->name,
                'evaluator_id_number' => $user->email,
                'evaluator_signature' => '',
                'worker_signature' => '',
                'signed_at' => null,
            ]);
        });
    }

    private function validateTaskCard(WorkerCase $case, ?int $taskCardId): void
    {
        $cards = $this->occupationTaskCards($case);

        if ($cards->isEmpty()) {
            return;
        }

        if ($taskCardId === null) {
            throw ValidationException::withMessages([
                'task_card_id' => 'اختر بطاقة مهمة من بطاقات مهنة العامل',
            ]);
        }

        if (! $cards->contains('id', $taskCardId)) {
            throw ValidationException::withMessages([
                'task_card_id' => 'البطاقة المختارة ليست مرتبطة بمهنة العامل',
            ]);
        }
    }

    /**
     * @return Collection<int, TaskCard>
     */
    private function occupationTaskCards(WorkerCase $case): Collection
    {
        return TaskCard::query()
            ->whereIn(
                'id',
                DB::table('task_card_professions')
                    ->select('task_card_id')
                    ->where('profession', $case->occupation),
            )
            ->get()
            ->values();
    }

    private function validate(WorkerCase $case, array $scores): void
    {
        $scoreRules = [];
        $scoreAttributes = [];
        $criteria = app(EvaluationTemplateData::class)->sections($case);
        $keys = [];

        foreach ($criteria as $sectionCriteria) {
            $keys = [...$keys, ...array_keys($sectionCriteria)];
        }

        foreach ($keys as $key) {
            $scoreRules["scores.{$key}"] = 'bail|required|integer|between:0,5';
            $scoreAttributes["scores.{$key}"] = 'معيار رقم '.$key;
        }

        $validator = Validator::make([
            'scores' => $scores,
        ], [
            'scores' => ['required', 'array:'.implode(',', $keys)],
            ...$scoreRules,
        ], [
            'required' => ':attribute — اختر درجة من 0 إلى 5',
            'integer' => ':attribute يجب أن يكون رقمًا صحيحًا',
            'between' => ':attribute يجب أن يكون بين 0 و5',
        ], [
            'scores' => 'الدرجات',
            ...$scoreAttributes,
        ]);

        if ($validator->fails()) {
            throw ValidationException::withMessages($validator->errors()->messages());
        }
    }

    private function ensureEvaluatable(WorkerCase $case): void
    {
        $existing = $case->evaluation()->first();

        if ($existing && $existing->signed_at !== null) {
            throw ValidationException::withMessages([
                'scores' => 'النموذج مقفل بعد التوقيع، لا يمكن تعديله',
            ]);
        }
    }
}

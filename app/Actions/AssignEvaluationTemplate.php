<?php

namespace App\Actions;

use App\Models\EvaluationTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignEvaluationTemplate
{
    /**
     * @return array{evaluation_template_id: ?int, evaluation_template_snapshot: ?array}
     */
    public function handle(string $occupation, bool $hasPractical, ?int $templateId): array
    {
        if (! $hasPractical) {
            return [
                'evaluation_template_id' => null,
                'evaluation_template_snapshot' => null,
            ];
        }

        if ($templateId === null) {
            throw ValidationException::withMessages([
                'evaluationTemplateId' => 'اختر نموذج تقييم مرتبطاً بالمهنة قبل إنشاء الملف',
            ]);
        }

        $template = EvaluationTemplate::query()->find($templateId);
        $isProfessionLinked = $template !== null && DB::table('evaluation_template_professions')
            ->where('evaluation_template_id', $template->id)
            ->where('profession', $occupation)
            ->exists();

        if (! $isProfessionLinked) {
            throw ValidationException::withMessages([
                'evaluationTemplateId' => 'النموذج المختار غير مرتبط بالمهنة المحددة',
            ]);
        }

        return [
            'evaluation_template_id' => $template->id,
            'evaluation_template_snapshot' => [
                'name' => $template->name,
                'criteria' => $template->criteria,
            ],
        ];
    }
}

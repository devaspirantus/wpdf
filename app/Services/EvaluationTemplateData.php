<?php

namespace App\Services;

use App\Actions\SaveEvaluation;
use App\Models\WorkerCase;
use LogicException;

class EvaluationTemplateData
{
    /**
     * @return array<string, array<int, string>>
     */
    public function sections(WorkerCase $case): array
    {
        $snapshot = $case->evaluation_template_snapshot;

        if ($snapshot === null) {
            return SaveEvaluation::SECTIONS;
        }

        if (! is_array($snapshot['criteria'] ?? null)) {
            throw new LogicException('نسخة نموذج التقييم المحفوظة غير صالحة.');
        }

        $sections = [];
        $criterionNumber = 1;

        foreach ($snapshot['criteria'] as $section) {
            if (! is_array($section) || ! is_string($section['title'] ?? null) || ! is_array($section['criteria'] ?? null)) {
                throw new LogicException('نسخة نموذج التقييم المحفوظة غير صالحة.');
            }

            $sectionCriteria = [];
            foreach ($section['criteria'] as $criterion) {
                if (! is_string($criterion)) {
                    throw new LogicException('نسخة نموذج التقييم المحفوظة غير صالحة.');
                }

                $sectionCriteria[$criterionNumber++] = $criterion;
            }

            if ($sectionCriteria === []) {
                throw new LogicException('نسخة نموذج التقييم المحفوظة غير صالحة.');
            }

            $sections[$section['title']] = $sectionCriteria;
        }

        if ($sections === []) {
            throw new LogicException('نسخة نموذج التقييم المحفوظة غير صالحة.');
        }

        return $sections;
    }

    public function name(WorkerCase $case): string
    {
        return $case->evaluation_template_snapshot['name'] ?? 'النموذج الافتراضي';
    }
}

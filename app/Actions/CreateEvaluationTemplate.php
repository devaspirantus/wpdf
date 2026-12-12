<?php

namespace App\Actions;

use App\Models\EvaluationTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CreateEvaluationTemplate
{
    /**
     * @param  list<string>  $professions
     * @param  list<array{title: string, criteria: list<string>}>  $sections
     */
    public function handle(string $name, array $professions, array $sections): EvaluationTemplate
    {
        $validator = Validator::make([
            'name' => $name,
            'professions' => $professions,
            'sections' => $sections,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'professions' => ['required', 'array', 'min:1'],
            'professions.*' => ['required', 'string', 'distinct', Rule::exists('professions', 'name')],
            'sections' => ['required', 'array', 'min:1', 'max:4'],
            'sections.*.title' => ['required', 'string', 'max:80'],
            'sections.*.criteria' => ['required', 'array', 'min:1'],
            'sections.*.criteria.*' => ['required', 'string', 'max:120'],
        ], [
            'required' => 'هذا الحقل مطلوب',
            'max' => 'تجاوزت القيمة الحد المسموح',
            'min' => 'أضف قسماً ومعياراً واحداً على الأقل',
            'in' => 'المهنة المحددة غير صحيحة',
            'exists' => 'المهنة المحددة غير صحيحة',
            'distinct' => 'لا يمكن ربط المهنة بالنموذج أكثر من مرة',
        ]);

        if ($validator->fails()) {
            throw ValidationException::withMessages($validator->errors()->messages());
        }

        if (array_sum(array_map(
            static fn (array $section): int => count($section['criteria']),
            $sections,
        )) > 13) {
            throw ValidationException::withMessages([
                'sections' => 'لا يمكن أن يتجاوز مجموع معايير النموذج 13 معياراً حتى يظهر كاملاً في ملف PDF.',
            ]);
        }

        return DB::transaction(function () use ($name, $professions, $sections): EvaluationTemplate {
            $template = EvaluationTemplate::query()->create([
                'name' => $name,
                'criteria' => array_map(
                    static fn (array $section): array => [
                        'title' => trim($section['title']),
                        'criteria' => array_values(array_map('trim', $section['criteria'])),
                    ],
                    $sections,
                ),
            ]);

            DB::table('evaluation_template_professions')->insert(
                array_map(
                    static fn (string $profession): array => [
                        'evaluation_template_id' => $template->id,
                        'profession' => $profession,
                    ],
                    $professions,
                ),
            );

            return $template;
        });
    }
}

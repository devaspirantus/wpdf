<?php

namespace App\Actions;

use App\Models\EvaluationTemplate;
use App\Models\Profession;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CreateProfession
{
    private const STATION_REQUIRED_MESSAGE = 'يجب تعيين محطة واحدة على الأقل (نظري أو عملي) للمهنة';

    public function handle(string $name, int $branchId, bool $requiresTheory = true, bool $requiresPractical = true): Profession
    {
        $name = trim($name);

        if (! $requiresTheory && ! $requiresPractical) {
            throw ValidationException::withMessages([
                'requiresTheory' => self::STATION_REQUIRED_MESSAGE,
            ]);
        }

        Validator::make([
            'name' => $name,
            'branchId' => $branchId,
            'requiresTheory' => $requiresTheory,
            'requiresPractical' => $requiresPractical,
        ], [
            'name' => ['required', 'string', 'max:255', Rule::unique('professions', 'name')->where('branch_id', $branchId)],
            'branchId' => ['required', 'integer', Rule::exists('branches', 'id')],
            'requiresTheory' => ['required', 'boolean'],
            'requiresPractical' => ['required', 'boolean'],
        ], [
            'required' => 'هذا الحقل مطلوب',
            'unique' => 'المهنة موجودة مسبقاَ في هذا الفرع',
            'max' => 'اسم المهنة يتجاوز الحد المسموح',
            'exists' => 'الفرع المحدد غير صحيح',
        ], [
            'branchId' => 'الفرع',
            'name' => 'اسم المهنة',
        ])->validate();

        return DB::transaction(function () use ($name, $branchId, $requiresTheory, $requiresPractical): Profession {
            $template = EvaluationTemplate::query()->where('name', 'النموذج الافتراضي')->oldest('id')->first();
            if ($template === null) {
                throw ValidationException::withMessages([
                    'name' => 'تعذرت إضافة المهنة لعدم وجود نموذج التقييم الافتراضي.',
                ]);
            }
            try {
                $profession = Profession::query()->create([
                    'name' => $name,
                    'branch_id' => $branchId,
                    'requires_theory' => $requiresTheory,
                    'requires_practical' => $requiresPractical,
                ]);
            } catch (UniqueConstraintViolationException $e) {
                throw ValidationException::withMessages(['name' => 'المهنة موجودة مسبقاَ']);
            }

            DB::table('evaluation_template_professions')->insert([
                'evaluation_template_id' => $template->id,
                'profession' => $profession->name,
            ]);

            return $profession;
        });
    }
}

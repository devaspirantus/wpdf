<?php

namespace App\Actions;

use App\Models\EvaluationTemplate;
use App\Models\Profession;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CreateProfession
{
    public function handle(string $name): Profession
    {
        $name = trim($name);
        Validator::make(['name' => $name], [
            'name' => ['required', 'string', 'max:255', 'unique:professions,name'],
        ], [
            'required' => 'اسم المهنة مطلوب',
            'unique' => 'المهنة موجودة مسبقاً',
            'max' => 'اسم المهنة يتجاوز الحد المسموح',
        ])->validate();

        return DB::transaction(function () use ($name): Profession {
            $template = EvaluationTemplate::query()->where('name', 'النموذج الافتراضي')->oldest('id')->first();
            if ($template === null) {
                throw ValidationException::withMessages([
                    'name' => 'تعذرت إضافة المهنة لعدم وجود نموذج التقييم الافتراضي.',
                ]);
            }
            try {
                $profession = Profession::query()->create(['name' => $name]);
            } catch (UniqueConstraintViolationException $e) {
                throw ValidationException::withMessages(['name' => 'المهنة موجودة مسبقاً']);
            }

            DB::table('evaluation_template_professions')->insert([
                'evaluation_template_id' => $template->id,
                'profession' => $profession->name,
            ]);

            return $profession;
        });
    }
}

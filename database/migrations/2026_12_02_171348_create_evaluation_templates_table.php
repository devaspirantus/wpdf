<?php

use App\Actions\SaveEvaluation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->json('criteria');
            $table->timestamps();
        });

        Schema::create('evaluation_template_professions', function (Blueprint $table) {
            $table->foreignId('evaluation_template_id')->constrained()->cascadeOnDelete();
            $table->string('profession');
            $table->unique(['evaluation_template_id', 'profession'], 'eval_template_profession_unique');
        });

        Schema::table('worker_cases', function (Blueprint $table) {
            $table->foreignId('evaluation_template_id')
                ->nullable()
                ->after('has_practical')
                ->constrained('evaluation_templates')
                ->restrictOnDelete();
            $table->json('evaluation_template_snapshot')->nullable()->after('evaluation_template_id');
        });

        $criteria = [];
        foreach (SaveEvaluation::SECTIONS as $title => $sectionCriteria) {
            $criteria[] = [
                'title' => $title,
                'criteria' => array_values($sectionCriteria),
            ];
        }

        $templateId = DB::table('evaluation_templates')->insertGetId([
            'name' => 'النموذج الافتراضي',
            'criteria' => json_encode($criteria, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (config('wpdf.professions', []) as $profession) {
            DB::table('evaluation_template_professions')->insert([
                'evaluation_template_id' => $templateId,
                'profession' => $profession,
            ]);
        }

        $snapshot = json_encode([
            'name' => 'النموذج الافتراضي',
            'criteria' => $criteria,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        DB::table('worker_cases')
            ->where('has_practical', true)
            ->update([
                'evaluation_template_id' => $templateId,
                'evaluation_template_snapshot' => $snapshot,
            ]);
    }

    public function down(): void
    {
        Schema::table('worker_cases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('evaluation_template_id');
            $table->dropColumn('evaluation_template_snapshot');
        });

        Schema::dropIfExists('evaluation_template_professions');
        Schema::dropIfExists('evaluation_templates');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profession_branches', function (Blueprint $table): void {
            $table->foreignId('profession_id')->constrained('professions')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->unique(['profession_id', 'branch_id']);
            $table->timestamps();
        });

        DB::table('professions')
            ->whereNotNull('branch_id')
            ->orderBy('id')
            ->chunk(200, function (Collection $professions): void {
                if ($professions->isEmpty()) {
                    return;
                }

                $now = now()->format('Y-m-d H:i:s');

                DB::table('profession_branches')->insert($professions
                    ->map(fn ($profession) => [
                        'profession_id' => $profession->id,
                        'branch_id' => $profession->branch_id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])
                    ->all());
            });

        $this->deduplicateNamesByBranch();

        Schema::table('professions', function (Blueprint $table): void {
            $table->dropForeign(['branch_id']);
        });
        DB::statement('ALTER TABLE professions DROP INDEX professions_branch_id_name_unique');
        Schema::table('professions', function (Blueprint $table): void {
            $table->dropColumn('branch_id');
        });
        DB::statement('ALTER TABLE professions ADD UNIQUE professions_name_unique (name)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE professions DROP INDEX professions_name_unique');
        Schema::table('professions', function (Blueprint $table): void {
            $table->foreignId('branch_id')->nullable()->after('id');
            $table->foreign('branch_id')->references('id')->on('branches')->restrict();
        });

        $firstBranchPerProfession = DB::table('profession_branches')
            ->orderBy('profession_id')
            ->orderBy('branch_id')
            ->get()
            ->groupBy('profession_id');

        foreach ($firstBranchPerProfession as $professionId => $rows) {
            DB::table('professions')->where('id', $professionId)->update(['branch_id' => $rows->first()->branch_id]);
        }

        DB::statement('ALTER TABLE professions MODIFY branch_id BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE professions ADD UNIQUE professions_branch_id_name_unique (branch_id, name)');
        Schema::drop('profession_branches');
    }

    /**
     * Names must be globally unique after this migration. When the legacy
     * per-branch uniqueness allowed the same name in multiple branches, the
     * first profession (lowest id) keeps the name and the rest get a branch
     * suffix, so existing string-based pivot rows keep pointing at the
     * surviving profession.
     */
    private function deduplicateNamesByBranch(): void
    {
        $duplicates = DB::table('professions')
            ->select('name')
            ->groupBy('name')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('name');

        foreach ($duplicates as $name) {
            $professions = DB::table('professions as p')
                ->join('profession_branches as pb', 'pb.profession_id', '=', 'p.id')
                ->join('branches as b', 'b.id', '=', 'pb.branch_id')
                ->where('p.name', $name)
                ->orderBy('p.id')
                ->get(['p.id as id', 'b.name as branch_name']);

            foreach ($professions->skip(1) as $entry) {
                DB::table('professions')
                    ->where('id', $entry->id)
                    ->update(['name' => "{$name} ({$entry->branch_name})"]);
            }
        }
    }
};

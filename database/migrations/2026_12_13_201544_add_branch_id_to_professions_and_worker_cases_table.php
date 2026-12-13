<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hq = DB::table('branches')->where('name', 'المقر الرئيسي')->value('id');

        Schema::table('professions', function (Blueprint $table): void {
            $table->foreignId('branch_id')->nullable()->after('id');
        });
        DB::table('professions')->update(['branch_id' => $hq]);
        DB::statement('ALTER TABLE professions DROP INDEX professions_name_unique');
        DB::statement('ALTER TABLE professions ADD UNIQUE professions_branch_id_name_unique (branch_id, name)');
        Schema::table('professions', function (Blueprint $table): void {
            $table->foreign('branch_id')->references('id')->on('branches')->restrict();
        });
        DB::statement('ALTER TABLE professions MODIFY branch_id BIGINT UNSIGNED NOT NULL');

        Schema::table('worker_cases', function (Blueprint $table): void {
            $table->foreignId('branch_id')->nullable()->after('id');
            $table->foreign('branch_id')->references('id')->on('branches')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('worker_cases', function (Blueprint $table): void {
            $table->dropForeign(['branch_id']);
            $table->dropColumn('branch_id');
        });

        Schema::table('professions', function (Blueprint $table): void {
            $table->dropForeign(['branch_id']);
        });
        DB::statement('ALTER TABLE professions DROP INDEX professions_branch_id_name_unique');
        DB::statement('ALTER TABLE professions ADD UNIQUE professions_name_unique (name)');
        Schema::table('professions', function (Blueprint $table): void {
            $table->dropColumn('branch_id');
        });
    }
};

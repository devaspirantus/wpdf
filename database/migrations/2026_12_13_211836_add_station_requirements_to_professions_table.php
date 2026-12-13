<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('professions', function (Blueprint $table): void {
            $table->boolean('requires_theory')->default(true)->after('name');
            $table->boolean('requires_practical')->default(true)->after('requires_theory');
        });

        DB::table('professions')
            ->where('requires_theory', false)
            ->where('requires_practical', false)
            ->update(['requires_practical' => true]);
    }

    public function down(): void
    {
        Schema::table('professions', function (Blueprint $table): void {
            $table->dropColumn(['requires_theory', 'requires_practical']);
        });
    }
};

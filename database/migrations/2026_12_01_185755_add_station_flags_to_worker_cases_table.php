<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('worker_cases', function (Blueprint $table) {
            $table->boolean('has_theory')->default(true)->after('status');
            $table->boolean('has_practical')->default(true)->after('has_theory');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('worker_cases', function (Blueprint $table) {
            $table->dropColumn(['has_theory', 'has_practical']);
        });
    }
};

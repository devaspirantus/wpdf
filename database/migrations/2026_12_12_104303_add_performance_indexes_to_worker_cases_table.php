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
            $table->index(['status', 'created_at'], 'worker_cases_status_created_at_index');
            $table->index(['passport_number', 'created_at'], 'worker_cases_passport_created_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('worker_cases', function (Blueprint $table) {
            $table->dropIndex('worker_cases_status_created_at_index');
            $table->dropIndex('worker_cases_passport_created_at_index');
        });
    }
};

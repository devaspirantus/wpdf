<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('worker_cases', function (Blueprint $table) {
            $table->double('country_id_number')->nullable()->after('ticket_number');
            $table->double('previous_residency_number')->nullable()->after('country_id_number');
            $table->boolean('has_participation')->nullable()->after('previous_residency_number');
            $table->string('lab_type')->nullable()->after('has_participation');
            $table->string('project_name')->nullable()->after('lab_type');
        });
    }

    public function down(): void
    {
        Schema::table('worker_cases', function (Blueprint $table) {
            $table->dropColumn([
                'country_id_number',
                'previous_residency_number',
                'has_participation',
                'lab_type',
                'project_name',
            ]);
        });
    }
};

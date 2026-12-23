<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::table('worker_cases', function (Blueprint $table) {
            $table->foreignId('lab_type_id')->nullable()->after('has_participation');
            $table->foreignId('project_id')->nullable()->after('lab_type_id');

            $table->dropColumn(['lab_type', 'project_name']);

            $table->foreign('lab_type_id')->references('id')->on('lab_types')->nullOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->nullOnDelete();
        });
    }

    public function down(): void
    {
        throw new LogicException('Rolling back lab types and projects would delete administrator-created data.');
    }
};

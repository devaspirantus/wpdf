<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_card_professions', function (Blueprint $table) {
            $table->foreignId('task_card_id')->constrained()->cascadeOnDelete();
            $table->string('profession');
            $table->unique(['task_card_id', 'profession'], 'task_card_profession_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_card_professions');
    }
};

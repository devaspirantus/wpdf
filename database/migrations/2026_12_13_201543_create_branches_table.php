<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        if (! DB::table('branches')->where('name', 'المقر الرئيسي')->exists()) {
            DB::table('branches')->insert(['name' => 'المقر الرئيسي', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        throw new LogicException('Rolling back branches would delete administrator-created data.');
    }
};

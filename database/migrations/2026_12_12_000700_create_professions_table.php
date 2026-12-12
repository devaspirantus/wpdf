<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('professions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        $names = collect(config('wpdf.professions', []))
            ->merge(DB::table('worker_cases')->distinct()->pluck('occupation'))
            ->merge(DB::table('evaluation_template_professions')->distinct()->pluck('profession'))
            ->filter(fn ($name) => is_string($name) && trim($name) !== '')
            ->unique();

        foreach ($names as $name) {
            if (! DB::table('professions')->where('name', $name)->exists()) {
                DB::table('professions')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        throw new LogicException('Rolling back professions would delete administrator-created data.');
    }
};

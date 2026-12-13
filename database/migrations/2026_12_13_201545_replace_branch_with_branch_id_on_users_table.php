<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('branch_id')->nullable()->after('role');
        });

        foreach (DB::table('users')->whereNotNull('branch')->distinct()->pluck('branch') as $branchName) {
            $branchId = DB::table('branches')->where('name', $branchName)->value('id');
            if ($branchId === null) {
                $branchId = DB::table('branches')->insertGetId(['name' => $branchName]);
            }
            DB::table('users')->where('branch', $branchName)->update(['branch_id' => $branchId]);
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('branch');
            $table->foreign('branch_id')->references('id')->on('branches')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['branch_id']);
            $table->string('branch')->nullable()->after('role');
        });

        $join = DB::select('SELECT u.id AS user_id, b.name AS branch FROM users u LEFT JOIN branches b ON b.id = u.branch_id');
        foreach ($join as $row) {
            DB::table('users')->where('id', $row->user_id)->update(['branch' => $row->branch]);
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('branch_id');
        });
    }
};

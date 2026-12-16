<?php

namespace App\Models;

use Database\Factories\BranchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class Branch extends Model
{
    /** @use HasFactory<BranchFactory> */
    use HasFactory;

    public function professions(): BelongsToMany
    {
        return $this->belongsToMany(Profession::class, 'profession_branches')
            ->using(ProfessionBranch::class)
            ->withPivot(['branch_id'])
            ->withTimestamps();
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'branch_id');
    }

    public function workerCases(): HasMany
    {
        return $this->hasMany(WorkerCase::class, 'branch_id');
    }
}

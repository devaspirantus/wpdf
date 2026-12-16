<?php

namespace App\Models;

use Database\Factories\ProfessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'requires_theory', 'requires_practical'])]
class Profession extends Model
{
    /** @use HasFactory<ProfessionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'requires_theory' => 'boolean',
            'requires_practical' => 'boolean',
        ];
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'profession_branches')
            ->using(ProfessionBranch::class)
            ->withPivot(['branch_id'])
            ->withTimestamps();
    }
}

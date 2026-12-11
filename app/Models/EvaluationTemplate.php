<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'criteria'])]
class EvaluationTemplate extends Model
{
    protected function casts(): array
    {
        return [
            'criteria' => 'array',
        ];
    }

    public function workerCases(): HasMany
    {
        return $this->hasMany(WorkerCase::class, 'evaluation_template_id');
    }
}

<?php

namespace App\Models;

use Database\Factories\LabTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class LabType extends Model
{
    /** @use HasFactory<LabTypeFactory> */
    use HasFactory;

    public function workerCases(): HasMany
    {
        return $this->hasMany(WorkerCase::class, 'lab_type_id');
    }
}

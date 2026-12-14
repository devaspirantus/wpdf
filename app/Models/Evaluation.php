<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'case_id',
    'task_card_id',
    'scores',
    'evaluator_name',
    'evaluator_id_number',
    'evaluator_signature',
    'worker_signature',
    'signed_at',
])]
class Evaluation extends Model
{
    const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'scores' => 'array',
            'signed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function workerCase(): BelongsTo
    {
        return $this->belongsTo(WorkerCase::class, 'case_id');
    }

    public function taskCard(): BelongsTo
    {
        return $this->belongsTo(TaskCard::class, 'task_card_id');
    }
}

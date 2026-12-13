<?php

namespace App\Models;

use App\Enums\Difficulty;
use Database\Factories\TaskCardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'equipment',
    'scenario',
    'steps',
    'difficulty',
])]
class TaskCard extends Model
{
    /** @use HasFactory<TaskCardFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'difficulty' => Difficulty::class,
        ];
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'task_card_id');
    }
}

<?php

namespace App\Models;

use App\Enums\CaseStatus;
use App\Enums\Station;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'full_name',
    'branch_id',
    'occupation',
    'passport_number',
    'ticket_number',
    'status',
    'has_theory',
    'has_practical',
    'evaluation_template_id',
    'evaluation_template_snapshot',
    'country_id_number',
    'previous_residency_number',
    'has_participation',
    'lab_type_id',
    'project_id',
])]
class WorkerCase extends Model
{
    protected $attributes = [
        'has_theory' => true,
        'has_practical' => true,
    ];

    protected function casts(): array
    {
        return [
            'status' => CaseStatus::class,
            'has_theory' => 'boolean',
            'has_practical' => 'boolean',
            'evaluation_template_snapshot' => 'array',
            'country_id_number' => 'float',
            'previous_residency_number' => 'float',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function labType(): BelongsTo
    {
        return $this->belongsTo(LabType::class, 'lab_type_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'case_id');
    }

    public function evaluation(): HasOne
    {
        return $this->hasOne(Evaluation::class, 'case_id');
    }

    public function evaluationTemplate(): BelongsTo
    {
        return $this->belongsTo(EvaluationTemplate::class, 'evaluation_template_id');
    }

    public function stationVisits(): HasMany
    {
        return $this->hasMany(StationVisit::class, 'case_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(CaseReturn::class, 'case_id');
    }

    public function latestReturn(): HasOne
    {
        return $this->hasOne(CaseReturn::class, 'case_id')->latestOfMany('created_at');
    }

    public function isReturned(): bool
    {
        return $this->status === CaseStatus::returned;
    }

    public function returnedToStation(): ?Station
    {
        return $this->isReturned() ? $this->latestReturn?->returned_to_station : null;
    }

    public function activeReturn(): ?CaseReturn
    {
        return $this->isReturned() ? $this->latestReturn : null;
    }

    public function hasAnyReturn(): bool
    {
        return $this->returns()->exists();
    }
}

<?php

namespace App\Models;

use App\Enums\CaseStatus;
use App\Enums\Station;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['full_name', 'occupation', 'passport_number', 'ticket_number', 'status', 'has_theory', 'has_practical'])]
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
        ];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'case_id');
    }

    public function evaluation(): HasOne
    {
        return $this->hasOne(Evaluation::class, 'case_id');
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

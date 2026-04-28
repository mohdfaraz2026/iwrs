<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KitAssignment extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = [
        'study_id',
        'site_id',
        'subject_id',
        'visit_id',
        'randomization_id',
        'drug_kit_id',
        'assignment_number',
        'assignment_type',
        'status',
        'assigned_at',
        'assigned_by_user_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
        ];
    }

    public function randomization(): BelongsTo
    {
        return $this->belongsTo(Randomization::class);
    }

    public function drugKit(): BelongsTo
    {
        return $this->belongsTo(DrugKit::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(KitReturn::class);
    }

    public function replacementRequests(): HasMany
    {
        return $this->hasMany(ReplacementKitRequest::class);
    }
}

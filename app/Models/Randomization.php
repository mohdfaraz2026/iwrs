<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Randomization extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = [
        'edc_study_id',
        'edc_site_id',
        'edc_subject_id',
        'scheme_id',
        'stratum_id',
        'list_entry_id',
        'randomization_arm_id',
        'kit_id',
        'randomization_number',
        'stratification_values',
        'randomized_at',
        'dispensed_at',
        'performed_by_user_id',
        'source_system',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'randomized_at' => 'datetime',
            'dispensed_at' => 'datetime',
            'stratification_values' => 'array',
        ];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(RandomizationScheme::class, 'scheme_id');
    }

    public function stratum(): BelongsTo
    {
        return $this->belongsTo(RandomizationStratum::class, 'stratum_id');
    }

    public function listEntry(): BelongsTo
    {
        return $this->belongsTo(RandomizationListEntry::class, 'list_entry_id');
    }

    public function arm(): BelongsTo
    {
        return $this->belongsTo(RandomizationArm::class, 'randomization_arm_id');
    }

    public function kit(): BelongsTo
    {
        return $this->belongsTo(Kit::class);
    }

    public function kitAssignments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(KitAssignment::class);
    }
}

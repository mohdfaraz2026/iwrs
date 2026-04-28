<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kit extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = [
        'edc_study_id',
        'edc_site_id',
        'randomization_arm_id',
        'kit_number',
        'status',
        'expires_at',
        'dispensed_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'date',
            'dispensed_at' => 'datetime',
        ];
    }

    public function arm(): BelongsTo
    {
        return $this->belongsTo(RandomizationArm::class, 'randomization_arm_id');
    }
}

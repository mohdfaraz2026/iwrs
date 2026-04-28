<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnblindingEvent extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = [
        'study_id',
        'site_id',
        'subject_id',
        'randomization_id',
        'randomization_arm_id',
        'event_number',
        'requested_role',
        'reason',
        'medical_necessity_confirmation',
        'unblinded_at',
        'unblinded_by_user_id',
        'revealed_payload',
    ];

    protected function casts(): array
    {
        return [
            'unblinded_at' => 'datetime',
            'revealed_payload' => 'array',
        ];
    }

    public function randomization(): BelongsTo
    {
        return $this->belongsTo(Randomization::class);
    }

    public function arm(): BelongsTo
    {
        return $this->belongsTo(RandomizationArm::class, 'randomization_arm_id');
    }
}

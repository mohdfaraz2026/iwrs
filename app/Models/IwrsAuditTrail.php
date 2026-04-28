<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class IwrsAuditTrail extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = [
        'event_type',
        'auditable_type',
        'auditable_id',
        'study_id',
        'site_id',
        'subject_id',
        'actor_user_id',
        'actor_role',
        'source_system',
        'ip_address',
        'user_agent',
        'old_values',
        'new_values',
        'reason',
        'signature_meaning',
        'record_hash',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Schema;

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
        'previous_hash',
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

    protected static function booted(): void
    {
        static::creating(function (IwrsAuditTrail $audit): void {
            if (! Schema::connection('iwrs')->hasColumn($audit->getTable(), 'record_hash')) {
                return;
            }

            $request = request();
            $audit->reason ??= $request->attributes->get('part11_signature_reason');
            $audit->signature_meaning ??= $request->attributes->get('part11_signature_meaning');
            $audit->occurred_at ??= now();
            $audit->previous_hash = Schema::connection('iwrs')->hasColumn($audit->getTable(), 'previous_hash')
                ? self::query()->latest('id')->value('record_hash')
                : null;
            $audit->record_hash = hash('sha256', json_encode([
                'previous_hash' => $audit->previous_hash,
                'event_type' => $audit->event_type,
                'auditable_type' => $audit->auditable_type,
                'auditable_id' => $audit->auditable_id,
                'study_id' => $audit->study_id,
                'site_id' => $audit->site_id,
                'subject_id' => $audit->subject_id,
                'actor_user_id' => $audit->actor_user_id,
                'old_values' => $audit->old_values,
                'new_values' => $audit->new_values,
                'reason' => $audit->reason,
                'signature_meaning' => $audit->signature_meaning,
                'occurred_at' => optional($audit->occurred_at)->toJSON(),
            ], JSON_UNESCAPED_SLASHES));
        });
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }
}

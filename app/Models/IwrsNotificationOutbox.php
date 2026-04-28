<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IwrsNotificationOutbox extends Model
{
    protected $connection = 'iwrs';

    protected $table = 'iwrs_notification_outbox';

    protected $fillable = [
        'notification_type',
        'study_id',
        'site_id',
        'subject_id',
        'recipient_email',
        'recipient_name',
        'subject',
        'payload',
        'status',
        'attempts',
        'queued_at',
        'sent_at',
        'failed_at',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'queued_at' => 'datetime',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }
}

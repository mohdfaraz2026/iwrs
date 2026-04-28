<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IwrsApiRequest extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = [
        'request_id',
        'source_system',
        'endpoint',
        'method',
        'study_id',
        'site_id',
        'subject_id',
        'request_payload',
        'response_payload',
        'response_status',
        'idempotency_key',
        'received_at',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'request_payload' => 'array',
            'response_payload' => 'array',
            'received_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }
}

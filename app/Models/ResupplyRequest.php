<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResupplyRequest extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = [
        'study_id',
        'site_id',
        'request_number',
        'trigger_type',
        'requested_quantity',
        'approved_quantity',
        'status',
        'reason',
        'requested_by_user_id',
        'approved_by_user_id',
        'approved_at',
        'fulfillment_shipment_id',
        'fulfilled_by_user_id',
        'fulfilled_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'fulfilled_at' => 'datetime',
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = [
        'study_id',
        'site_id',
        'shipment_number',
        'from_location',
        'to_location',
        'carrier',
        'tracking_number',
        'status',
        'shipped_at',
        'received_at',
        'acknowledged_at',
        'created_by_user_id',
        'received_by_user_id',
        'acknowledged_by_user_id',
        'acknowledgment_notes',
    ];

    protected function casts(): array
    {
        return [
            'shipped_at' => 'datetime',
            'received_at' => 'datetime',
            'acknowledged_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }
}

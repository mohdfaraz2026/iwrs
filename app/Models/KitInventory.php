<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KitInventory extends Model
{
    protected $connection = 'iwrs';

    protected $table = 'kit_inventory';

    protected $fillable = [
        'drug_kit_id',
        'study_id',
        'site_id',
        'location_type',
        'location_name',
        'status',
        'received_at',
        'quarantined_at',
        'quarantine_reason',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'quarantined_at' => 'datetime',
        ];
    }

    public function drugKit(): BelongsTo
    {
        return $this->belongsTo(DrugKit::class);
    }
}

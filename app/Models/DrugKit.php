<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DrugKit extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = [
        'study_id',
        'randomization_arm_id',
        'kit_number',
        'kit_type',
        'blinded_label',
        'lot_number',
        'batch_number',
        'manufactured_at',
        'expires_at',
        'status',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'manufactured_at' => 'date',
            'expires_at' => 'date',
            'metadata' => 'array',
        ];
    }

    public function arm(): BelongsTo
    {
        return $this->belongsTo(RandomizationArm::class, 'randomization_arm_id');
    }

    public function inventory(): HasOne
    {
        return $this->hasOne(KitInventory::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(KitAssignment::class);
    }
}

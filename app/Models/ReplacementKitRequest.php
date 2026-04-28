<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReplacementKitRequest extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = [
        'kit_assignment_id',
        'replacement_drug_kit_id',
        'status',
        'reason',
        'requested_by_user_id',
        'approved_by_user_id',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(KitAssignment::class, 'kit_assignment_id');
    }

    public function replacementDrugKit(): BelongsTo
    {
        return $this->belongsTo(DrugKit::class, 'replacement_drug_kit_id');
    }
}

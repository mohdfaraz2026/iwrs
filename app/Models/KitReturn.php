<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KitReturn extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = [
        'kit_assignment_id',
        'drug_kit_id',
        'return_number',
        'returned_at',
        'condition',
        'quantity_returned',
        'accountability_notes',
        'received_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'returned_at' => 'datetime',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(KitAssignment::class, 'kit_assignment_id');
    }

    public function drugKit(): BelongsTo
    {
        return $this->belongsTo(DrugKit::class);
    }
}

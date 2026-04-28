<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RandomizationListEntry extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = [
        'randomization_block_id',
        'randomization_arm_id',
        'sequence_number',
        'assignment_code',
        'is_allocated',
        'allocated_randomization_id',
        'allocated_at',
    ];

    protected function casts(): array
    {
        return [
            'is_allocated' => 'boolean',
            'allocated_at' => 'datetime',
        ];
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(RandomizationBlock::class, 'randomization_block_id');
    }

    public function arm(): BelongsTo
    {
        return $this->belongsTo(RandomizationArm::class, 'randomization_arm_id');
    }

    public function allocatedRandomization(): BelongsTo
    {
        return $this->belongsTo(Randomization::class, 'allocated_randomization_id');
    }
}

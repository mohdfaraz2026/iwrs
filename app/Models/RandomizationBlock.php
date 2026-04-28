<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RandomizationBlock extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = [
        'randomization_stratum_id',
        'block_number',
        'block_size',
        'status',
    ];

    public function stratum(): BelongsTo
    {
        return $this->belongsTo(RandomizationStratum::class, 'randomization_stratum_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(RandomizationListEntry::class);
    }
}

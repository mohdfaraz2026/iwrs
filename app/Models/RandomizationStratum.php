<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RandomizationStratum extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = [
        'randomization_scheme_id',
        'stratum_key',
        'factors',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'factors' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(RandomizationScheme::class, 'randomization_scheme_id');
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(RandomizationBlock::class);
    }

    public function randomizations(): HasMany
    {
        return $this->hasMany(Randomization::class, 'stratum_id');
    }
}

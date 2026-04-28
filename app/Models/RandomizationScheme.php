<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RandomizationScheme extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = [
        'study_id',
        'name',
        'method',
        'block_sizes',
        'stratification_factors',
        'allocation_mode',
        'is_blinded',
        'seed_hash',
        'status',
        'created_by_user_id',
        'approved_by_user_id',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'block_sizes' => 'array',
            'stratification_factors' => 'array',
            'is_blinded' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function strata(): HasMany
    {
        return $this->hasMany(RandomizationStratum::class);
    }

    public function randomizations(): HasMany
    {
        return $this->hasMany(Randomization::class, 'scheme_id');
    }
}

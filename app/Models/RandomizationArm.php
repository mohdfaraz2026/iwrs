<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RandomizationArm extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = [
        'edc_study_id',
        'name',
        'code',
        'blinded_label',
        'ratio',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function randomizations(): HasMany
    {
        return $this->hasMany(Randomization::class);
    }

    public function listEntries(): HasMany
    {
        return $this->hasMany(RandomizationListEntry::class);
    }

    public function drugKits(): HasMany
    {
        return $this->hasMany(DrugKit::class);
    }
}

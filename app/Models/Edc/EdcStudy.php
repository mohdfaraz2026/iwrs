<?php

namespace App\Models\Edc;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EdcStudy extends Model
{
    protected $connection = 'edc';

    protected $table = 'studies';

    public function sites(): HasMany
    {
        return $this->hasMany(EdcSite::class, 'study_id');
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(EdcSubject::class, 'study_id');
    }
}

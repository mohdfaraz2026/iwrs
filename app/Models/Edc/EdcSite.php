<?php

namespace App\Models\Edc;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EdcSite extends Model
{
    protected $connection = 'edc';

    protected $table = 'sites';

    public function study(): BelongsTo
    {
        return $this->belongsTo(EdcStudy::class, 'study_id');
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(EdcSubject::class, 'site_id');
    }
}

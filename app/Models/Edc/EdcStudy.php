<?php

namespace App\Models\Edc;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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

    public function users(): BelongsToMany
    {
        $pivotTable = config('database.connections.edc.database').'.study_user';

        return $this->belongsToMany(User::class, $pivotTable, 'study_id', 'user_id')->withTimestamps();
    }
}

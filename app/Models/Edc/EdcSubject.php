<?php

namespace App\Models\Edc;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EdcSubject extends Model
{
    protected $connection = 'edc';

    protected $table = 'subjects';

    protected $fillable = [
        'randomization_number',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'enrolled_at' => 'date',
        ];
    }

    public function study(): BelongsTo
    {
        return $this->belongsTo(EdcStudy::class, 'study_id');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(EdcSite::class, 'site_id');
    }
}

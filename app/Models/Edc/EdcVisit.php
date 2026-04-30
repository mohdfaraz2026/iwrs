<?php

namespace App\Models\Edc;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EdcVisit extends Model
{
    protected $connection = 'edc';

    protected $table = 'visits';

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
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

    public function subject(): BelongsTo
    {
        return $this->belongsTo(EdcSubject::class, 'subject_id');
    }
}

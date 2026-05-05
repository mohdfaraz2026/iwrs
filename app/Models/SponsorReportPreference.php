<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SponsorReportPreference extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = [
        'user_id',
        'study_id',
        'report_slug',
        'is_favorite',
        'last_accessed_at',
    ];

    protected $casts = [
        'is_favorite' => 'boolean',
        'last_accessed_at' => 'datetime',
    ];
}

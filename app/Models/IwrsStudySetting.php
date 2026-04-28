<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IwrsStudySetting extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = [
        'study_id',
        'is_blinded',
        'randomization_number_prefix',
        'randomization_number_next',
        'kit_number_prefix',
        'settings',
        'status',
        'created_by_user_id',
        'approved_by_user_id',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'is_blinded' => 'boolean',
            'settings' => 'array',
            'approved_at' => 'datetime',
        ];
    }
}

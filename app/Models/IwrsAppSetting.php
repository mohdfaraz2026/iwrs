<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IwrsAppSetting extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = [
        'setting_key',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }
}

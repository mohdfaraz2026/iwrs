<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IwrsUserPermission extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = ['user_id', 'permissions', 'updated_by_user_id'];

    protected function casts(): array
    {
        return ['permissions' => 'array'];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IwrsRolePermissionDefault extends Model
{
    protected $connection = 'iwrs';

    protected $fillable = ['role', 'permissions'];

    protected function casts(): array
    {
        return ['permissions' => 'array'];
    }
}

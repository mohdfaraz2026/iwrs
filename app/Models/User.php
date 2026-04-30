<?php

namespace App\Models;

use App\Models\Edc\EdcStudy;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Throwable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $connection = 'edc';

    protected $fillable = [
        'name',
        'email',
        'mobile',
        'password',
        'slug',
        'role',
        'permissions',
        'status',
        'profile_picture',
        'last_login',
        'login_count',
        'remember_token',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
            'last_login' => 'datetime',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super-admin';
    }

    public function isSponsor(): bool
    {
        return $this->role === 'sponsor';
    }

    public function redirectPath(): string
    {
        return $this->isSponsor() ? sponsor_route_path('dashboard') : admin_route_path('dashboard');
    }

    public function hasPermission(string $module, string $action = 'view'): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $permissions = (array) ($this->permissions ?? []);
        $modulePermissions = (array) ($permissions[$module] ?? []);

        return (bool) ($modulePermissions[$action] ?? true);
    }

    public static function rolePermissionDefaultsFromDatabase(): array
    {
        try {
            if (! Schema::connection('edc')->hasTable('role_permission_defaults')) {
                return [];
            }
        } catch (Throwable) {
            return [];
        }

        return [];
    }

    public function studies(): BelongsToMany
    {
        return $this->belongsToMany(EdcStudy::class, 'study_user', 'user_id', 'study_id')->withTimestamps();
    }
}

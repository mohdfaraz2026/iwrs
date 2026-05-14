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

    public const ROLE_SUPER_ADMIN = 'super-admin';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_STUDY_MANAGER = 'study-manager';
    public const ROLE_CRA = 'cra';
    public const ROLE_MONITOR = 'monitor';
    public const ROLE_HOSPITAL = 'hospital';
    public const ROLE_SITE_COORDINATOR = 'site-coordinator';
    public const ROLE_PHARMACIST = 'pharmacist';
    public const ROLE_SPONSOR = 'sponsor';
    public const ROLE_PI = 'pi';
    public const ROLE_INVESTIGATOR = 'investigator';
    public const ROLE_SUPPLY_MANAGER = 'supply-manager';
    public const ROLE_AUDITOR = 'auditor';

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
            'locked_until' => 'datetime',
            'password_changed_at' => 'datetime',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isSponsor(): bool
    {
        return $this->role === self::ROLE_SPONSOR;
    }

    public function isGlobalOperationsRole(): bool
    {
        return in_array($this->role, [
            self::ROLE_ADMIN,
            self::ROLE_SUPPLY_MANAGER,
        ], true);
    }

    public function isPiLikeRole(): bool
    {
        return in_array($this->role, [
            self::ROLE_PI,
            self::ROLE_INVESTIGATOR,
        ], true);
    }

    public function isCraLikeRole(): bool
    {
        return in_array($this->role, [
            self::ROLE_CRA,
            self::ROLE_MONITOR,
            self::ROLE_AUDITOR,
        ], true);
    }

    public function isHospitalLikeRole(): bool
    {
        return in_array($this->role, [
            self::ROLE_HOSPITAL,
            self::ROLE_SITE_COORDINATOR,
            self::ROLE_PHARMACIST,
        ], true);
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
        $pivotTable = config('database.connections.edc.database').'.study_user';

        return $this->belongsToMany(EdcStudy::class, $pivotTable, 'user_id', 'study_id')->withTimestamps();
    }
}

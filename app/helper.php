<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

if (! function_exists('admin_prefix')) {
    function admin_prefix(): string
    {
        return trim((string) config('panel.path', 'portal'), '/');
    }
}

if (! function_exists('admin_route_path')) {
    function admin_route_path($path = null): string
    {
        $prefix = admin_prefix();
        $path = trim(strtolower((string) $path), '/');

        return $path !== '' ? $prefix.'/'.$path : $prefix;
    }
}

if (! function_exists('admin_url')) {
    function admin_url($path = null): string
    {
        return url('/'.admin_route_path($path));
    }
}

if (! function_exists('aurl')) {
    function aurl($path = null): string
    {
        return admin_url($path);
    }
}

if (! function_exists('sponsor_route_path')) {
    function sponsor_route_path($path = null): string
    {
        $base = 'sponsor';
        $path = trim((string) $path, '/');

        return $path !== '' ? $base.'/'.$path : $base;
    }
}

if (! function_exists('sponsor_url')) {
    function sponsor_url($path = null): string
    {
        return url('/'.sponsor_route_path($path));
    }
}

if (! function_exists('storage_url')) {
    function storage_url($path): string
    {
        return asset('storage/'.ltrim((string) $path, '/'));
    }
}

if (! function_exists('storage_cdn')) {
    function storage_cdn($asset): string
    {
        if (! Config::get('app.cdn')) {
            return asset('storage/'.ltrim((string) $asset, '/'));
        }

        return asset('storage/'.ltrim((string) $asset, '/'));
    }
}

if (! function_exists('userIcon')) {
    function userIcon($path = null): string
    {
        if ($path && (Storage::disk('public')->exists($path) || file_exists(public_path('storage/'.ltrim((string) $path, '/'))))) {
            return storage_url($path);
        }

        return storage_url('user.jpg');
    }
}

if (! function_exists('unslugify')) {
    function unslugify($text): string
    {
        return ucwords(trim(str_replace('-', ' ', (string) $text)));
    }
}

if (! function_exists('has_admin_permission')) {
    function has_admin_permission(string $module, string $action = 'view'): bool
    {
        return Auth::check();
    }
}

if (! function_exists('can_access_admin_menu')) {
    function can_access_admin_menu(array $modules, string $action = 'view'): bool
    {
        return Auth::check();
    }
}

if (! function_exists('iwrs_can')) {
    function iwrs_can(string $permission): bool
    {
        if (! Auth::check()) {
            return false;
        }

        if (Auth::user()->isSuperAdmin()) {
            return true;
        }

        [$module, $action] = iwrs_permission_alias($permission);

        return iwrs_has_module_permission($module, $action);
    }
}

if (! function_exists('iwrs_can_any')) {
    function iwrs_can_any(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (iwrs_can($permission)) {
                return true;
            }
        }

        return false;
    }
}

if (! function_exists('iwrs_permission_alias')) {
    function iwrs_permission_alias(string $permission): array
    {
        $aliases = (array) config('iwrs_permissions.permission_aliases', []);

        if (isset($aliases[$permission])) {
            return $aliases[$permission];
        }

        $parts = explode('.', $permission, 2);

        return [$parts[0] ?? $permission, $parts[1] ?? 'view'];
    }
}

if (! function_exists('iwrs_has_module_permission')) {
    function iwrs_has_module_permission(string $module, string $action = 'view'): bool
    {
        if (! Auth::check()) {
            return false;
        }

        if (Auth::user()->isSuperAdmin()) {
            return true;
        }

        $permissions = iwrs_permissions_for_user(Auth::user());

        return (bool) data_get($permissions, "$module.$action", false);
    }
}

if (! function_exists('iwrs_permissions_for_user')) {
    function iwrs_permissions_for_user($user): array
    {
        static $cache = [];

        $cacheKey = (string) ($user->id ?? 'guest');
        if (array_key_exists($cacheKey, $cache)) {
            return $cache[$cacheKey];
        }

        $userOverride = DB::connection('iwrs')
            ->table('iwrs_user_permissions')
            ->where('user_id', $user->id)
            ->value('permissions');

        if ($userOverride) {
            return $cache[$cacheKey] = (array) json_decode($userOverride, true);
        }

        return $cache[$cacheKey] = iwrs_default_permissions_for_role((string) ($user->role ?? ''));
    }
}

if (! function_exists('iwrs_default_permissions_for_role')) {
    function iwrs_default_permissions_for_role(string $role): array
    {
        $databaseDefault = DB::connection('iwrs')
            ->table('iwrs_role_permission_defaults')
            ->where('role', $role)
            ->value('permissions');

        if ($databaseDefault) {
            return (array) json_decode($databaseDefault, true);
        }

        return (array) config("iwrs_permissions.base_role_permissions.$role", []);
    }
}

if (! function_exists('iwrs_app_setting')) {
    function iwrs_app_setting(string $settingKey, array $default = []): array
    {
        static $cache = [];

        if (array_key_exists($settingKey, $cache)) {
            return $cache[$settingKey];
        }

        $payload = DB::connection('iwrs')
            ->table('iwrs_app_settings')
            ->where('setting_key', $settingKey)
            ->value('payload');

        if (! $payload) {
            return $cache[$settingKey] = $default;
        }

        return $cache[$settingKey] = array_replace_recursive($default, (array) json_decode($payload, true));
    }
}

if (! function_exists('iwrs_sponsor_settings')) {
    function iwrs_sponsor_settings(): array
    {
        return iwrs_app_setting('sponsor_portal', [
            'portal_label' => 'Sponsor Portal',
            'brand_name' => config('app.name', 'IWRS'),
            'help_title' => 'Help Desk',
            'technical_email' => 'support@sourcetranscript.com',
            'iwrs_email' => 'pallavi@ardent-cro.com',
            'phone' => '7507779566',
            'official_website' => 'https://www.sourcetranscript.com',
            'alternate_website' => 'https://www.acrs-iwrs.com',
            'dcf_title' => 'Data Correction Form',
            'logo_path' => null,
            'dcf_document_path' => 'documents/iwrs-data-correction-form.pdf',
        ]);
    }
}

if (! function_exists('iwrs_sponsor_logo_url')) {
    function iwrs_sponsor_logo_url(): ?string
    {
        $path = iwrs_sponsor_settings()['logo_path'] ?? null;

        if (! $path) {
            return null;
        }

        if (Storage::disk('public')->exists($path)) {
            return storage_url($path);
        }

        return null;
    }
}

if (! function_exists('iwrs_sponsor_dcf_url')) {
    function iwrs_sponsor_dcf_url(): string
    {
        $path = iwrs_sponsor_settings()['dcf_document_path'] ?? 'documents/iwrs-data-correction-form.pdf';

        if (str_starts_with($path, 'documents/')) {
            return asset($path);
        }

        if (Storage::disk('public')->exists($path)) {
            return storage_url($path);
        }

        return asset('documents/iwrs-data-correction-form.pdf');
    }
}

<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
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

<?php

namespace App\Http\Controllers\Iwrs;

use App\Http\Controllers\Controller;
use App\Models\IwrsRolePermissionDefault;
use App\Models\IwrsUserPermission;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AccessControlController extends Controller
{
    public function users(Request $request): View
    {
        $this->authorizeSuperAdmin();

        $roles = config('iwrs_permissions.roles', []);
        $filters = [
            'name' => trim((string) $request->query('filter_name', '')),
            'email' => trim((string) $request->query('filter_email', '')),
            'role' => trim((string) $request->query('filter_role', '')),
            'source' => trim((string) $request->query('filter_source', '')),
        ];

        $overrideUserIds = IwrsUserPermission::query()->pluck('user_id');

        $usersQuery = User::query()
            ->whereIn('role', array_keys($roles))
            ->when($filters['name'] !== '', fn ($query) => $query->where('name', 'like', '%'.$filters['name'].'%'))
            ->when($filters['email'] !== '', fn ($query) => $query->where('email', 'like', '%'.$filters['email'].'%'))
            ->when(array_key_exists($filters['role'], $roles), fn ($query) => $query->where('role', $filters['role']))
            ->when($filters['source'] === 'override', fn ($query) => $query->whereIn('id', $overrideUserIds))
            ->when($filters['source'] === 'role-default', fn ($query) => $query->whereNotIn('id', $overrideUserIds))
            ->orderBy('role')
            ->orderBy('name');

        $users = $usersQuery->get();
        $templateUsers = User::query()
            ->whereIn('role', array_keys($roles))
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        $userPermissions = IwrsUserPermission::query()
            ->whereIn('user_id', $users->pluck('id'))
            ->get()
            ->keyBy('user_id');
        $effectivePermissions = $templateUsers->mapWithKeys(fn (User $user) => [
            $user->id => iwrs_permissions_for_user($user),
        ]);

        return view('iwrs.access.users', [
            'users' => $users,
            'templateUsers' => $templateUsers,
            'userPermissions' => $userPermissions,
            'effectivePermissions' => $effectivePermissions,
            'modules' => config('iwrs_permissions.modules', []),
            'actions' => config('iwrs_permissions.actions', []),
            'roles' => $roles,
            'filters' => $filters,
        ]);
    }

    public function editUser(User $user): View
    {
        $this->authorizeSuperAdmin();
        abort_unless(array_key_exists($user->role, config('iwrs_permissions.roles', [])), 404);

        $override = IwrsUserPermission::query()->where('user_id', $user->id)->first();

        return view('iwrs.access.user-form', [
            'user' => $user,
            'modules' => config('iwrs_permissions.modules', []),
            'actions' => config('iwrs_permissions.actions', []),
            'permissions' => $override?->permissions ?? iwrs_default_permissions_for_role($user->role),
            'usingOverride' => (bool) $override,
        ]);
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $this->authorizeSuperAdmin();
        abort_unless(array_key_exists($user->role, config('iwrs_permissions.roles', [])), 404);

        IwrsUserPermission::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'permissions' => $this->normalizePermissions((array) $request->input('permissions', [])),
                'updated_by_user_id' => Auth::id(),
            ],
        );

        return redirect(admin_route_path('access/users'))->with('smsg', 'IWRS user permissions updated successfully.');
    }

    public function resetUser(User $user): RedirectResponse
    {
        $this->authorizeSuperAdmin();
        IwrsUserPermission::query()->where('user_id', $user->id)->delete();

        return redirect(admin_route_path('access/users'))->with('smsg', 'User permissions reset to role defaults.');
    }

    public function roles(): View
    {
        $this->authorizeSuperAdmin();

        $roles = config('iwrs_permissions.roles', []);
        $roleDefaults = collect(array_keys($roles))->mapWithKeys(fn (string $role) => [
            $role => iwrs_default_permissions_for_role($role),
        ])->all();
        $userCounts = User::query()
            ->whereIn('role', array_keys($roles))
            ->selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role')
            ->all();

        return view('iwrs.access.roles', [
            'roles' => $roles,
            'modules' => config('iwrs_permissions.modules', []),
            'actions' => config('iwrs_permissions.actions', []),
            'roleDefaults' => $roleDefaults,
            'userCounts' => $userCounts,
        ]);
    }

    public function editRole(string $role): View
    {
        $this->authorizeSuperAdmin();
        abort_unless(array_key_exists($role, config('iwrs_permissions.roles', [])), 404);

        $roles = config('iwrs_permissions.roles', []);

        return view('iwrs.access.role-form', [
            'role' => $role,
            'roleLabel' => $roles[$role],
            'roles' => $roles,
            'modules' => config('iwrs_permissions.modules', []),
            'actions' => config('iwrs_permissions.actions', []),
            'permissions' => iwrs_default_permissions_for_role($role),
            'userCount' => User::query()->where('role', $role)->count(),
        ]);
    }

    public function updateRole(Request $request, string $role): RedirectResponse
    {
        $this->authorizeSuperAdmin();
        abort_unless(array_key_exists($role, config('iwrs_permissions.roles', [])), 404);

        IwrsRolePermissionDefault::query()->updateOrCreate(
            ['role' => $role],
            ['permissions' => $this->normalizePermissions((array) $request->input('permissions', []))],
        );

        return redirect(admin_route_path('access/roles'))->with('smsg', 'IWRS role default permissions updated successfully.');
    }

    public function resetRole(string $role): RedirectResponse
    {
        $this->authorizeSuperAdmin();
        abort_unless(array_key_exists($role, config('iwrs_permissions.roles', [])), 404);

        IwrsRolePermissionDefault::query()->where('role', $role)->delete();

        return redirect(admin_route_path('access/roles'))->with('smsg', 'Role permissions reset to base defaults.');
    }

    private function normalizePermissions(array $permissions): array
    {
        $normalized = [];
        foreach (array_keys(config('iwrs_permissions.modules', [])) as $module) {
            foreach (config('iwrs_permissions.actions', []) as $action) {
                $normalized[$module][$action] = (bool) Arr::get($permissions, "$module.$action", false);
            }
        }

        return $normalized;
    }

    private function authorizeSuperAdmin(): void
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403);
    }
}

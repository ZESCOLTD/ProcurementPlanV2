<?php

namespace App\Support;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

/**
 * One place for "may this person do that". The roles and permissions are stored with Spatie
 * (managed on the Roles and Users screens); config/access.php lists what the application checks.
 *
 * Everything here fails soft: if the permission tables are missing, nobody except the bootstrap
 * admins is allowed anything, instead of the application throwing.
 */
class Access
{
    public const GUARD = 'web';

    private static ?bool $ready = null;
    private static ?bool $hasDbSuperAdmin = null;

    /** Forget what was looked up during this request (used after changing roles and in tests). */
    public static function forget(): void
    {
        self::$ready = null;
        self::$hasDbSuperAdmin = null;

        try {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (Throwable) {
            // nothing cached, or no cache available
        }
    }

    /** True once the Spatie tables exist. */
    public static function ready(): bool
    {
        if (self::$ready !== null) {
            return self::$ready;
        }

        try {
            return self::$ready = Schema::hasTable(config('permission.table_names.roles', 'roles'))
                && Schema::hasTable(config('permission.table_names.permissions', 'permissions'))
                && Schema::hasTable(config('permission.table_names.model_has_roles', 'model_has_roles'))
                && Schema::hasTable(config('permission.table_names.role_has_permissions', 'role_has_permissions'));
        } catch (Throwable) {
            return self::$ready = false;
        }
    }

    public static function superAdminRole(): string
    {
        return (string)config('access.super_admin_role', 'Super Admin');
    }

    /** @return array<string, array<string, string>> group => [permission => description] */
    public static function catalogue(): array
    {
        return (array)config('access.permissions', []);
    }

    /** @return string[] */
    public static function permissionNames(): array
    {
        return array_keys(array_merge(...array_values(self::catalogue() ?: [[]])));
    }

    public static function description(string $permission): string
    {
        foreach (self::catalogue() as $items) {
            if (isset($items[$permission])) {
                return $items[$permission];
            }
        }

        return $permission;
    }

    /** Roles from config/access.php: they cannot be renamed or deleted. */
    public static function isSystemRole(string $name): bool
    {
        return array_key_exists($name, (array)config('access.roles', []));
    }

    public static function isBootstrapAdmin($user): bool
    {
        $manNo = trim((string)($user->man_no ?? ''));

        return $manNo !== '' && in_array($manNo, array_map('strval', (array)config('access.bootstrap_admins', [])), true);
    }

    /** Does at least one user hold the Super Admin role in the database? */
    public static function hasDatabaseSuperAdmin(): bool
    {
        if (self::$hasDbSuperAdmin !== null) {
            return self::$hasDbSuperAdmin;
        }

        if (! self::ready()) {
            return self::$hasDbSuperAdmin = false;
        }

        try {
            return self::$hasDbSuperAdmin = DB::table('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->where('roles.name', self::superAdminRole())
                ->where('model_has_roles.model_type', User::class)
                ->exists();
        } catch (Throwable) {
            return self::$hasDbSuperAdmin = false;
        }
    }

    public static function isSuperAdmin($user): bool
    {
        if (! $user) {
            return false;
        }

        try {
            if (self::ready() && method_exists($user, 'hasRole') && $user->hasRole(self::superAdminRole())) {
                return true;
            }
        } catch (Throwable) {
            // fall through to the bootstrap rule
        }

        // Until the Super Admin role has been given to somebody, the configured admins keep working.
        return self::isBootstrapAdmin($user) && ! self::hasDatabaseSuperAdmin();
    }

    public static function allows($user, string $permission): bool
    {
        if (! $user) {
            return false;
        }

        if (self::isSuperAdmin($user)) {
            return true;
        }

        if (! self::ready() || ! method_exists($user, 'hasPermissionTo')) {
            return false;
        }

        try {
            return (bool)$user->hasPermissionTo($permission, self::GUARD);
        } catch (Throwable) {
            return false; // permission not created yet, or the lookup failed
        }
    }

    public static function allowsAny($user, string ...$permissions): bool
    {
        foreach ($permissions as $permission) {
            if (self::allows($user, $permission)) {
                return true;
            }
        }

        return false;
    }

    /** Suspended with no end date, or until a date that has not passed. */
    public static function isSuspended($user): bool
    {
        if (! $user || ! $user->is_banned) {
            return false;
        }

        if (blank($user->banned_until)) {
            return true;
        }

        try {
            return Carbon::parse($user->banned_until)->isFuture();
        } catch (Throwable) {
            return true;
        }
    }

    /**
     * Create the permissions and starter roles, and make the bootstrap admins Super Admin. Safe to
     * run again: existing roles keep whatever permissions they have been given since.
     *
     * @return array{permissions:int, roles_created:string[], assigned:string[], missing:string[]}
     */
    public static function install(): array
    {
        $result = ['permissions' => 0, 'roles_created' => [], 'assigned' => [], 'missing' => []];

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $names = self::permissionNames();

        foreach ($names as $name) {
            Permission::findOrCreate($name, self::GUARD);
            $result['permissions']++;
        }

        foreach ((array)config('access.roles', []) as $roleName => $definition) {
            $existed = Role::query()->where('name', $roleName)->where('guard_name', self::GUARD)->exists();
            $role = Role::findOrCreate($roleName, self::GUARD);

            if ($existed) {
                continue;
            }

            $result['roles_created'][] = $roleName;
            $grants = $definition['permissions'] ?? [];
            $role->syncPermissions($grants === '*' ? $names : (array)$grants);
        }

        foreach ((array)config('access.bootstrap_admins', []) as $manNo) {
            $user = User::query()->where('man_no', (string)$manNo)->first();

            if (! $user) {
                $result['missing'][] = (string)$manNo;
                continue;
            }

            if (! $user->hasRole(self::superAdminRole())) {
                $user->assignRole(self::superAdminRole());
                $result['assigned'][] = (string)$manNo;
            }
        }

        self::forget();

        return $result;
    }
}

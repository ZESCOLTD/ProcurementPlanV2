<?php

namespace App\Http\Livewire\Admin;

use App\Models\User;
use App\Support\Access;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Throwable;

/**
 * Create roles and tick which permissions each one holds. Livewire actions do not pass through the
 * route middleware, so every action checks the permission again.
 */
class RoleIndex extends Component
{
    public bool $editing = false;

    #[Locked]
    public ?int $roleId = null;

    public string $name = '';

    /** @var string[] permission names ticked on the form */
    public array $selected = [];

    public function mount(): void
    {
        $this->authorizeManage();
    }

    private function authorizeManage(): void
    {
        abort_unless(Access::allows(auth()->user(), 'roles.manage'), 403);
    }

    public function create(): void
    {
        $this->authorizeManage();

        $this->resetErrorBag();
        $this->editing = true;
        $this->roleId = null;
        $this->name = '';
        $this->selected = [];
    }

    public function edit(int $id): void
    {
        $this->authorizeManage();

        $role = $this->findRole($id);

        $this->resetErrorBag();
        $this->editing = true;
        $this->roleId = $role->id;
        $this->name = $role->name;
        $this->selected = array_values(array_intersect(
            $role->permissions->pluck('name')->all(),
            Access::permissionNames()
        ));
    }

    public function cancel(): void
    {
        $this->resetErrorBag();
        $this->editing = false;
        $this->roleId = null;
        $this->name = '';
        $this->selected = [];
    }

    public function save(): void
    {
        $this->authorizeManage();

        $role = $this->roleId ? $this->findRole($this->roleId) : null;
        $isSystem = $role && Access::isSystemRole($role->name);
        $isSuperAdmin = $role && $role->name === Access::superAdminRole();

        $name = trim($this->name);

        // System roles keep their name, so the application's own rules keep working.
        if ($isSystem) {
            $name = $role->name;
        }

        $this->name = $name;
        $this->validate(['name' => ['required', 'string', 'max:60']]);

        $taken = Role::query()
            ->where('guard_name', Access::GUARD)
            ->where(DB::raw('LOWER(name)'), mb_strtolower($name))
            ->when($role, fn ($query) => $query->where('id', '!=', $role->id))
            ->exists();

        if ($taken) {
            $this->addError('name', 'A role with this name already exists.');

            return;
        }

        $permissions = array_values(array_intersect($this->selected, Access::permissionNames()));

        DB::transaction(function () use (&$role, $name, $permissions, $isSuperAdmin) {
            if (! $role) {
                $role = Role::create(['name' => $name, 'guard_name' => Access::GUARD]);
            } elseif ($role->name !== $name) {
                $role->update(['name' => $name]);
            }

            // The Super Admin role passes every check by itself; its ticks are not stored.
            if (! $isSuperAdmin) {
                foreach ($permissions as $permission) {
                    Permission::findOrCreate($permission, Access::GUARD);
                }

                $role->syncPermissions($permissions);
            }
        });

        Access::forget();

        session()->now('message', 'Role "' . $name . '" saved.');
        $this->cancel();
    }

    public function delete(int $id): void
    {
        $this->authorizeManage();

        $role = $this->findRole($id);

        if (Access::isSystemRole($role->name)) {
            session()->now('error', 'The "' . $role->name . '" role is built in and cannot be deleted.');

            return;
        }

        $users = $this->userCounts()[$role->id] ?? 0;

        if ($users > 0) {
            session()->now('error', 'The "' . $role->name . '" role is held by ' . $users . ' user(s). Take it off them first, then delete it.');

            return;
        }

        $role->delete();
        Access::forget();

        if ($this->roleId === $id) {
            $this->cancel();
        }

        session()->now('message', 'Role "' . $role->name . '" deleted.');
    }

    private function findRole(int $id): Role
    {
        return Role::query()->where('guard_name', Access::GUARD)->findOrFail($id);
    }

    /** @return array<int,int> role id => number of users holding it */
    private function userCounts(): array
    {
        try {
            return DB::table('model_has_roles')
                ->where('model_type', User::class)
                ->select('role_id', DB::raw('COUNT(*) AS user_count'))
                ->groupBy('role_id')
                ->pluck('user_count', 'role_id')
                ->map(fn ($count) => (int)$count)
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    public function render()
    {
        $ready = Access::ready();

        return view('livewire.admin.role-index', [
            'ready' => $ready,
            'roles' => $ready
                ? Role::query()->where('guard_name', Access::GUARD)->with('permissions')->orderBy('name')->get()
                : collect(),
            'userCounts' => $ready ? $this->userCounts() : [],
            'catalogue' => Access::catalogue(),
            'superRole' => Access::superAdminRole(),
            'editingRole' => $this->roleId && $ready ? Role::query()->find($this->roleId) : null,
        ]);
    }
}

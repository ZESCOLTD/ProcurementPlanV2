<?php

namespace App\Http\Livewire\Admin;

use App\Models\User;
use App\Support\Access;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

/**
 * Who can sign in and what role they hold. People appear here after their first login (the user row
 * is created from PHCMS), so there is nothing to "add". Livewire actions skip the route middleware,
 * so every action checks the permission again.
 */
class UserIndex extends Component
{
    use WithPagination;

    private const PER_PAGE = 15;

    public string $searchTerm = '';

    /** '' = everyone, 'none' = people with no role, otherwise a role name */
    public string $roleFilter = '';

    /** '' = everyone, 'suspended' */
    public string $statusFilter = '';

    #[Locked]
    public ?int $userId = null;

    /** @var string[] */
    public array $selectedRoles = [];

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'searchTerm' => ['except' => ''],
        'roleFilter' => ['except' => ''],
        'statusFilter' => ['except' => ''],
    ];

    public function mount(): void
    {
        abort_unless(Access::allowsAny(auth()->user(), 'users.view', 'users.manage'), 403);
    }

    public function updatingSearchTerm(): void
    {
        $this->resetPage();
    }

    public function updatingRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    private function authorizeManage(): void
    {
        abort_unless(Access::allows(auth()->user(), 'users.manage'), 403);
    }

    public function manage(int $id): void
    {
        $this->authorizeManage();

        $user = User::query()->with('roles')->findOrFail($id);

        $this->resetErrorBag();
        $this->userId = $user->id;
        $this->selectedRoles = $user->roles->pluck('name')->all();
    }

    public function cancel(): void
    {
        $this->resetErrorBag();
        $this->userId = null;
        $this->selectedRoles = [];
    }

    public function saveRoles(): void
    {
        $this->authorizeManage();

        $actor = auth()->user();
        $user = User::query()->with('roles')->findOrFail($this->userId);

        if ($user->is($actor)) {
            $this->addError('selectedRoles', 'You cannot change your own roles. Ask another administrator.');

            return;
        }

        $valid = Role::query()->where('guard_name', Access::GUARD)->pluck('name')->all();
        $new = array_values(array_intersect($this->selectedRoles, $valid));
        $old = $user->roles->pluck('name')->all();

        // Handing out (or taking away) Super Admin is reserved for Super Admins.
        $super = Access::superAdminRole();
        if (in_array($super, $new, true) !== in_array($super, $old, true) && ! Access::isSuperAdmin($actor)) {
            $this->addError('selectedRoles', 'Only a Super Admin can give or remove the ' . $super . ' role.');

            return;
        }

        $user->syncRoles($new);
        Access::forget();

        session()->now('message', ($user->name ?: $user->man_no) . ' now has ' . ($new ? implode(', ', $new) : 'no role') . '.');
        $this->cancel();
    }

    public function suspend(int $id): void
    {
        $this->authorizeManage();
        $this->changeSuspension($id, true);
    }

    public function restore(int $id): void
    {
        $this->authorizeManage();
        $this->changeSuspension($id, false);
    }

    private function changeSuspension(int $id, bool $suspend): void
    {
        $actor = auth()->user();
        $user = User::query()->findOrFail($id);

        if ($suspend && $user->is($actor)) {
            session()->now('error', 'You cannot suspend yourself.');

            return;
        }

        if ($suspend && Access::isSuperAdmin($user) && ! Access::isSuperAdmin($actor)) {
            session()->now('error', 'Only a Super Admin can suspend a Super Admin.');

            return;
        }

        // Query builder on purpose: a model update would trigger the PHCMS sync observer.
        User::query()->whereKey($user->getKey())->update([
            'is_banned' => $suspend ? 1 : 0,
            'banned_until' => null,
        ]);

        session()->now('message', ($user->name ?: $user->man_no) . ($suspend ? ' is suspended and will be signed out on the next click.' : ' can sign in again.'));
    }

    public function render()
    {
        $ready = Access::ready();
        $term = mb_strtolower(trim($this->searchTerm));

        $query = User::query()
            ->when($ready, fn ($q) => $q->with('roles'))
            ->when($term !== '', function ($q) use ($term) {
                $like = '%' . $term . '%';

                $q->where(function ($inner) use ($like) {
                    $inner->where(DB::raw('LOWER(name)'), 'LIKE', $like)
                        ->orWhere(DB::raw('LOWER(man_no)'), 'LIKE', $like)
                        ->orWhere(DB::raw('LOWER(email)'), 'LIKE', $like)
                        ->orWhere(DB::raw('LOWER(username)'), 'LIKE', $like);
                });
            })
            ->when($ready && $this->roleFilter === 'none', fn ($q) => $q->whereDoesntHave('roles'))
            ->when($ready && $this->roleFilter !== '' && $this->roleFilter !== 'none', function ($q) {
                $q->whereHas('roles', fn ($roles) => $roles->where('roles.name', $this->roleFilter));
            })
            ->when($this->statusFilter === 'suspended', fn ($q) => $q->where('is_banned', 1))
            ->orderBy('name');

        return view('livewire.admin.user-index', [
            'ready' => $ready,
            'users' => $query->paginate(self::PER_PAGE),
            'roleNames' => $ready ? Role::query()->where('guard_name', Access::GUARD)->orderBy('name')->pluck('name')->all() : [],
            'canManage' => Access::allows(auth()->user(), 'users.manage'),
            'me' => auth()->id(),
            'editing' => $this->userId ? User::query()->find($this->userId) : null,
        ]);
    }
}

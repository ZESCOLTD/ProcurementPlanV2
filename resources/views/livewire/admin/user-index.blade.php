<div>
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
        <div class="mr-3 mb-2">
            <h2 class="h4 font-weight-bold mb-1">Users</h2>
            <div class="text-muted">
                People appear here after their first sign-in. Give them a role to control what they can do.
                @if (Route::has('admin.roles') && \App\Support\Access::allows(auth()->user(), 'roles.manage'))
                    <a href="{{ route('admin.roles') }}">Manage roles</a>
                @endif
            </div>
        </div>
    </div>

    @if ($message = Session::get('message'))
        <div class="alert alert-success alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">&times;</button>
            <i class="fas fa-check-circle mr-1" aria-hidden="true"></i> {{ $message }}
        </div>
    @endif
    @if ($error = Session::get('error'))
        <div class="alert alert-danger alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">&times;</button>
            <i class="fas fa-exclamation-circle mr-1" aria-hidden="true"></i> {{ $error }}
        </div>
    @endif

    @unless ($ready)
        <div class="callout callout-warning">
            The roles and permissions tables are not in the database yet, so roles cannot be shown or given.
            Run the <code>create_permission_tables</code> migration, then <code>php artisan access:install</code>.
        </div>
    @endunless

    {{-- Give roles --}}
    @if ($editing && $canManage && $ready)
        <div class="card card-success card-outline shadow-sm">
            <div class="card-header">
                <h3 class="card-title font-weight-bold">
                    Roles for {{ $editing->name ?: $editing->man_no }}
                    <small class="text-muted ml-1">{{ $editing->man_no }}</small>
                </h3>
            </div>
            <form wire:submit="saveRoles">
                <div class="card-body">
                    @if (count($roleNames) === 0)
                        <p class="text-muted mb-0">
                            There are no roles yet. Run <code>php artisan access:install</code> or create one on the Roles screen.
                        </p>
                    @else
                        <div class="row">
                            @foreach ($roleNames as $roleName)
                                <div class="col-sm-6 col-lg-4 col-xl-3">
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input type="checkbox" class="custom-control-input" id="role-{{ $loop->index }}"
                                               value="{{ $roleName }}" wire:model="selectedRoles">
                                        <label class="custom-control-label font-weight-normal" for="role-{{ $loop->index }}">
                                            {{ $roleName }}
                                            @if (config('access.roles.' . $roleName . '.description'))
                                                <small class="d-block text-muted">{{ config('access.roles.' . $roleName . '.description') }}</small>
                                            @endif
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    @error('selectedRoles')
                    <div class="text-danger small mt-2"><i class="fas fa-exclamation-circle mr-1" aria-hidden="true"></i>{{ $message }}</div>
                    @enderror
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-success" wire:loading.attr="disabled" wire:target="saveRoles">
                        <span wire:loading.remove wire:target="saveRoles">Save roles</span>
                        <span wire:loading wire:target="saveRoles"><i class="fas fa-sync-alt fa-spin mr-1" aria-hidden="true"></i> Saving…</span>
                    </button>
                    <button type="button" class="btn btn-outline-secondary" wire:click="cancel">Cancel</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Filters --}}
    <div class="card shadow-sm">
        <div class="card-body pb-2">
            <div class="form-row">
                <div class="col-md-5 mb-2">
                    <div class="input-group">
                        <input wire:model.live.debounce.400ms="searchTerm" type="search" class="form-control"
                               placeholder="Search name, man no, email or username" aria-label="Search users">
                        <div class="input-group-append">
                            <span class="input-group-text">
                                <i class="fas fa-search" wire:loading.remove wire:target="searchTerm" aria-hidden="true"></i>
                                <i class="fas fa-sync-alt fa-spin" wire:loading wire:target="searchTerm" aria-hidden="true"></i>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-2">
                    <select wire:model.live="roleFilter" class="form-control" aria-label="Filter by role" @disabled(! $ready)>
                        <option value="">Any role</option>
                        <option value="none">No role</option>
                        @foreach ($roleNames as $roleName)
                            <option value="{{ $roleName }}">{{ $roleName }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <select wire:model.live="statusFilter" class="form-control" aria-label="Filter by status">
                        <option value="">Active and suspended</option>
                        <option value="suspended">Suspended only</option>
                    </select>
                </div>
                @if ($searchTerm !== '' || $roleFilter !== '' || $statusFilter !== '')
                    <div class="col-md-1 mb-2">
                        <button type="button" class="btn btn-outline-secondary btn-block" title="Clear filters"
                                wire:click="$set('searchTerm', ''); $set('roleFilter', ''); $set('statusFilter', '')">
                            <i class="fas fa-times" aria-hidden="true"></i>
                        </button>
                    </div>
                @endif
            </div>
        </div>

        <div class="card-body table-responsive p-0">
            <table class="table table-hover mb-0">
                <thead>
                <tr>
                    <th>User</th>
                    <th>Directorate</th>
                    <th>Roles</th>
                    <th>Status</th>
                    @if ($canManage)
                        <th class="text-right">Actions</th>
                    @endif
                </tr>
                </thead>
                <tbody>
                @forelse ($users as $user)
                    @php
                        $suspended = \App\Support\Access::isSuspended($user);
                        $isMe = (int)$user->id === (int)$me;
                    @endphp
                    <tr wire:key="user-{{ $user->id }}">
                        <td>
                            @if ($user->man_no)
                                <a class="font-weight-bold" href="{{ route('profile.show', $user->man_no) }}">{{ $user->name ?: $user->man_no }}</a>
                            @else
                                <span class="font-weight-bold">{{ $user->name ?: '—' }}</span>
                            @endif
                            @if ($isMe) <span class="badge badge-light border ml-1">You</span> @endif
                            <div class="text-muted small">{{ $user->man_no }}{{ $user->email ? ' · ' . $user->email : '' }}</div>
                        </td>
                        <td>
                            {{ $user->directorate ?: '—' }}
                            @if ($user->job_title) <div class="text-muted small">{{ $user->job_title }}</div> @endif
                        </td>
                        <td>
                            @if (! $ready)
                                <span class="text-muted small">—</span>
                            @else
                                @forelse ($user->roles as $role)
                                    <span class="badge {{ $role->name === \App\Support\Access::superAdminRole() ? 'badge-success' : 'badge-info' }} mr-1">{{ $role->name }}</span>
                                @empty
                                    <span class="text-muted small">No role</span>
                                @endforelse
                            @endif
                        </td>
                        <td>
                            @if ($suspended)
                                <span class="badge badge-danger">Suspended</span>
                            @else
                                <span class="badge badge-success">Active</span>
                            @endif
                        </td>
                        @if ($canManage)
                            <td class="text-right text-nowrap">
                                @if ($ready && ! $isMe)
                                    <button type="button" class="btn btn-sm btn-outline-success" wire:click="manage({{ $user->id }})">
                                        <i class="fas fa-user-tag mr-1" aria-hidden="true"></i> Roles
                                    </button>
                                @endif
                                @if ($suspended)
                                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="restore({{ $user->id }})">
                                        <i class="fas fa-undo mr-1" aria-hidden="true"></i> Restore
                                    </button>
                                @elseif (! $isMe)
                                    <button type="button" class="btn btn-sm btn-outline-danger" wire:click="suspend({{ $user->id }})"
                                            wire:confirm="Suspend {{ $user->name ?: $user->man_no }}? They will be signed out and cannot sign in until restored.">
                                        <i class="fas fa-user-slash mr-1" aria-hidden="true"></i> Suspend
                                    </button>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $canManage ? 5 : 4 }}" class="text-center text-muted py-4">No users match.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="card-footer d-flex justify-content-center">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>

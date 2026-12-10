<div>
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
        <div class="mr-3 mb-2">
            <h2 class="h4 font-weight-bold mb-1">Roles</h2>
            <div class="text-muted">
                A role is a named set of permissions. Give roles to people on the
                @if (Route::has('admin.users')) <a href="{{ route('admin.users') }}">Users</a> @else Users @endif
                screen.
            </div>
        </div>

        @if ($ready)
            <button type="button" class="btn btn-success mb-2" wire:click="create">
                <i class="fas fa-plus mr-1" aria-hidden="true"></i> New role
            </button>
        @endif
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
            The roles and permissions tables are not in the database yet. Run the
            <code>create_permission_tables</code> migration, then <code>php artisan access:install</code>.
        </div>
    @endunless

    {{-- Create / edit --}}
    @if ($editing)
        @php $isSuper = $editingRole && $editingRole->name === $superRole; @endphp
        <div class="card card-success card-outline shadow-sm">
            <div class="card-header">
                <h3 class="card-title font-weight-bold">
                    {{ $editingRole ? 'Edit role: ' . $editingRole->name : 'New role' }}
                </h3>
            </div>
            <form wire:submit="save">
                <div class="card-body">
                    <div class="form-group" style="max-width: 420px">
                        <label for="role-name">Role name</label>
                        <input id="role-name" type="text" wire:model="name" maxlength="60"
                               class="form-control @error('name') is-invalid @enderror"
                               @if ($editingRole && \App\Support\Access::isSystemRole($editingRole->name)) disabled @endif
                               placeholder="e.g. Directorate Reviewer">
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        @if ($editingRole && \App\Support\Access::isSystemRole($editingRole->name))
                            <small class="form-text text-muted">Built-in role: the name is fixed.</small>
                        @endif
                    </div>

                    @if ($isSuper)
                        <div class="callout callout-info mb-0">
                            <i class="fas fa-infinity mr-1" aria-hidden="true"></i>
                            Super Admin holds every permission, now and in future. There is nothing to tick.
                        </div>
                    @else
                        <label class="d-block">Permissions</label>
                        <div class="row">
                            @foreach ($catalogue as $group => $items)
                                <div class="col-md-6 col-xl-4 mb-3">
                                    <div class="border rounded p-3 h-100">
                                        <div class="font-weight-bold mb-2">{{ $group }}</div>
                                        @foreach ($items as $permission => $description)
                                            <div class="custom-control custom-checkbox mb-1">
                                                <input type="checkbox" class="custom-control-input"
                                                       id="perm-{{ $loop->parent->index }}-{{ $loop->index }}"
                                                       value="{{ $permission }}" wire:model="selected">
                                                <label class="custom-control-label font-weight-normal"
                                                       for="perm-{{ $loop->parent->index }}-{{ $loop->index }}">
                                                    {{ $description }}
                                                    <small class="d-block text-muted">{{ $permission }}</small>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-success" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save">Save role</span>
                        <span wire:loading wire:target="save"><i class="fas fa-sync-alt fa-spin mr-1" aria-hidden="true"></i> Saving…</span>
                    </button>
                    <button type="button" class="btn btn-outline-secondary" wire:click="cancel">Cancel</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Roles --}}
    <div class="card shadow-sm">
        <div class="card-body table-responsive p-0">
            <table class="table table-hover mb-0">
                <thead>
                <tr>
                    <th>Role</th>
                    <th class="text-center">Users</th>
                    <th>Permissions</th>
                    <th class="text-right">Actions</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($roles as $role)
                    @php
                        $system = \App\Support\Access::isSystemRole($role->name);
                        $count = $userCounts[$role->id] ?? 0;
                        $held = $role->permissions->pluck('name')->intersect(\App\Support\Access::permissionNames());
                    @endphp
                    <tr wire:key="role-{{ $role->id }}">
                        <td>
                            <span class="font-weight-bold">{{ $role->name }}</span>
                            @if ($system) <span class="badge badge-light border ml-1">Built in</span> @endif
                            @if (config('access.roles.' . $role->name . '.description'))
                                <div class="text-muted small">{{ config('access.roles.' . $role->name . '.description') }}</div>
                            @endif
                        </td>
                        <td class="text-center">{{ $count }}</td>
                        <td>
                            @if ($role->name === $superRole)
                                <span class="badge badge-success">All permissions</span>
                            @elseif ($held->isEmpty())
                                <span class="text-muted small">None yet</span>
                            @else
                                @foreach ($held as $permission)
                                    <span class="badge badge-info mr-1" title="{{ $permission }}">{{ \App\Support\Access::description($permission) }}</span>
                                @endforeach
                            @endif
                        </td>
                        <td class="text-right text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-success" wire:click="edit({{ $role->id }})">
                                <i class="fas fa-edit mr-1" aria-hidden="true"></i> Edit
                            </button>
                            @unless ($system)
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                        wire:click="delete({{ $role->id }})"
                                        wire:confirm="Delete the role &quot;{{ $role->name }}&quot;?">
                                    <i class="fas fa-trash mr-1" aria-hidden="true"></i> Delete
                                </button>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">
                            No roles yet. Run <code>php artisan access:install</code> to create the starter roles, or add one above.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

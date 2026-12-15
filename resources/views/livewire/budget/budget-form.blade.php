<div>
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
        <div class="mr-3 mb-2">
            <h2 class="h4 font-weight-bold mb-1">{{ $editing ? 'Edit budget year' : 'Add budget year' }}</h2>
            <div class="text-muted">
                A plan is a budget year and a version of it. People pick it on the Budget year page, and every submission is saved against it.
            </div>
        </div>
        <a class="btn btn-outline-secondary mb-2" href="{{ route('budget.index') }}">
            <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Back to budget years
        </a>
    </div>

    <div class="row">
        <div class="col-lg-7 col-xl-6">
            <form wire:submit="submit" novalidate>
                <div class="card shadow-sm card-success card-outline">
                    <div class="card-body">

                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">
                                <i class="fas fa-exclamation-circle mr-1" aria-hidden="true"></i>
                                Please fix the {{ $errors->count() === 1 ? 'problem' : 'problems' }} below.
                            </div>
                        @endif

                        @if ($locked)
                            <div class="callout callout-info">
                                <p class="mb-0">
                                    <i class="fas fa-lock mr-1" aria-hidden="true"></i>
                                    {{ number_format($used) }} {{ $used === 1 ? 'item has' : 'items have' }} already been submitted to this plan,
                                    so the year and version are locked. You can still rename it.
                                </p>
                            </div>
                        @endif

                        <div class="form-group">
                            <label for="budget-name">Name</label>
                            <input id="budget-name" type="text" wire:model="name" maxlength="255" autocomplete="off"
                                   class="form-control @error('name') is-invalid @enderror"
                                   placeholder="e.g. 2027 Procurement Plan">
                            @error('name') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                        </div>

                        <div class="form-row">
                            <div class="form-group col-sm-6">
                                <label for="budget-year">Year</label>
                                <input id="budget-year" type="number" inputmode="numeric" min="2000" max="2100" step="1"
                                       wire:model.live.debounce.400ms="year" @disabled($locked)
                                       class="form-control @error('year') is-invalid @enderror"
                                       placeholder="e.g. {{ now()->year + 1 }}">
                                @error('year') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                            </div>

                            <div class="form-group col-sm-6">
                                <label for="budget-version">Version</label>
                                <input id="budget-version" type="number" inputmode="numeric" min="1" max="99" step="1"
                                       wire:model.live.debounce.400ms="version" @disabled($locked)
                                       class="form-control @error('version') is-invalid @enderror"
                                       placeholder="e.g. 1">
                                @error('version') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                                <small class="form-text text-muted">Use 2, 3 &hellip; for a revised plan of the same year.</small>
                            </div>
                        </div>

                        @if (filled($year) && filled($version) && ! $errors->has('year') && ! $errors->has('version'))
                            <div class="text-muted small mb-3">
                                This will appear as <b>{{ $year }} plan, version {{ $version }}</b>.
                            </div>
                        @endif

                        <div class="form-group">
                            <label for="budget-annual-tag">Annual tag</label>
                            <input id="budget-annual-tag" type="text" wire:model.live.debounce.400ms="annualTag" maxlength="20" autocomplete="off"
                                   @disabled(! $tagReady)
                                   class="form-control @error('annualTag') is-invalid @enderror"
                                   placeholder="e.g. {{ filled($year) ? $year : now()->year + 1 }}">
                            @error('annualTag') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                            @if ($tagReady)
                                <small class="form-text text-muted">
                                    Saved as the annual tag on everything submitted to this plan: uploads, forms and the Excel downloads.
                                    It follows the year unless you type something different.
                                    @if ($locked) Items already saved keep the tag they have. @endif
                                </small>
                            @else
                                <small class="form-text text-warning">
                                    Not available yet: run <code>php artisan migrate</code> to add it.
                                </small>
                            @endif
                        </div>

                        @error('delete')
                            <div class="alert alert-danger mt-3 mb-0">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="card-footer bg-white d-flex flex-wrap align-items-center justify-content-between">
                        <div>
                            @if ($editing && ! $locked)
                                <button type="button" class="btn btn-outline-danger"
                                        wire:click="delete"
                                        wire:confirm="Delete this budget year? Nobody will be able to select it any more."
                                        wire:loading.attr="disabled">
                                    <i class="fas fa-trash-alt mr-1" aria-hidden="true"></i> Delete
                                </button>
                            @endif
                        </div>

                        <div>
                            <a class="btn btn-outline-secondary mr-1" href="{{ route('budget.index') }}">Cancel</a>
                            <button type="submit" class="btn btn-success" wire:loading.attr="disabled" wire:target="submit">
                                <span wire:loading.remove wire:target="submit">
                                    <i class="fas fa-save mr-1" aria-hidden="true"></i> {{ $editing ? 'Save changes' : 'Add budget year' }}
                                </span>
                                <span wire:loading wire:target="submit">
                                    <i class="fas fa-sync-alt fa-spin mr-1" aria-hidden="true"></i> Saving&hellip;
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

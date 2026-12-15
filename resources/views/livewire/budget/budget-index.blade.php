@php
    $hasCurrent = filled($currentYear);
    $isCurrent = fn ($item) => $hasCurrent
        && (string)$item->year === (string)$currentYear
        && (string)$item->version === (string)$currentVersion;
@endphp

<div>
    {{-- Header --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
        <div class="mr-3 mb-2">
            <h2 class="h4 font-weight-bold mb-1">Budget year</h2>
            <div class="text-muted">
                Choose the plan you want to work on. Submissions, uploads and aggregation all use the plan you pick here.
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center">
            <div class="input-group mr-2 mb-2" style="max-width: 260px">
                <input wire:model.live.debounce.400ms="searchTerm"
                       type="search"
                       class="form-control"
                       placeholder="Search year or name"
                       aria-label="Search budget years">
                <div class="input-group-append">
                    <span class="input-group-text">
                        <i class="fas fa-search" wire:loading.remove wire:target="searchTerm" aria-hidden="true"></i>
                        <i class="fas fa-sync-alt fa-spin" wire:loading wire:target="searchTerm" aria-hidden="true"></i>
                    </span>
                </div>
            </div>

            @if ($canAdd)
                <a class="btn btn-success mb-2" href="{{ route('budget.create') }}">
                    <i class="fas fa-plus mr-1" aria-hidden="true"></i> Add budget year
                </a>
            @endif
        </div>
    </div>

    @if ($message = Session::get('message'))
        <div class="alert alert-info alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">&times;</button>
            <i class="fas fa-info-circle mr-1" aria-hidden="true"></i> {{ $message }}
        </div>
    @endif

    {{-- Current selection --}}
    @if ($hasCurrent)
        <div class="callout callout-success d-flex flex-wrap align-items-center justify-content-between">
            <div class="mr-3">
                <div class="text-muted small">Currently working on</div>
                <div class="h5 mb-0 font-weight-bold">
                    {{ $currentYear }} plan{{ filled($currentVersion) ? ', version ' . $currentVersion : '' }}
                </div>
                @if ($currentStats)
                    <div class="small text-muted mt-1">
                        {{ number_format($currentStats['items']) }} {{ \Illuminate\Support\Str::plural('item', $currentStats['items']) }}
                        &middot; ZMW {{ number_format($currentStats['budget'], 2) }}
                        @if ($currentStats['last'])
                            &middot; last submission {{ $currentStats['last'] }}
                        @endif
                    </div>
                @endif
            </div>
            <div class="mt-2 mt-sm-0">
                <a class="btn btn-success" href="{{ route('submission.article.index') }}">
                    Open submissions <i class="fas fa-arrow-right ml-1" aria-hidden="true"></i>
                </a>
                <a class="btn btn-outline-success" href="{{ route('home') }}">Dashboard</a>
            </div>
        </div>
    @else
        <div class="callout callout-warning">
            <p class="mb-0">You have not chosen a budget year yet. Pick one below to continue.</p>
        </div>
    @endif

    {{-- Budgets --}}
    @if ($dataset->count() === 0)
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <i class="far fa-calendar-times fa-2x text-muted mb-3" aria-hidden="true"></i>
                <p class="h5 font-weight-bold mb-1">
                    {{ trim($searchTerm) !== '' ? 'No budget year matches “' . trim($searchTerm) . '”' : 'No budget years have been set up' }}
                </p>
                @if (trim($searchTerm) !== '')
                    <button type="button" class="btn btn-outline-secondary mt-2" wire:click="$set('searchTerm', '')">Clear search</button>
                @else
                    <p class="text-muted mb-0">Ask the budget administrator to add one.</p>
                @endif
            </div>
        </div>
    @else
        <div class="row">
            @foreach ($dataset as $item)
                @php
                    $current = $isCurrent($item);
                    $stats = $figures[trim((string)$item->year) . '|' . trim((string)$item->version)] ?? null;
                    $isLatest = ($latestVersions[trim((string)$item->year)] ?? null) === trim((string)$item->version);
                    $tag = trim((string)($item->annual_tag ?? ''));
                @endphp
                <div class="col-md-6 col-xl-4" wire:key="budget-{{ $item->id }}">
                    <div class="card shadow-sm h-100 {{ $current ? 'card-success card-outline' : '' }}">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <div class="display-4 font-weight-bold mb-0" style="line-height: 1">{{ $item->year ?? '—' }}</div>
                                    <div class="text-muted">{{ $item->name ?: 'Budget' }}</div>
                                </div>
                                <div class="text-right">
                                    <span class="badge badge-light border">Version {{ $item->version ?? '—' }}</span>
                                    @if ($current)
                                        <div class="mt-1"><span class="badge badge-success"><i class="fas fa-check mr-1" aria-hidden="true"></i> In use</span></div>
                                    @endif
                                    @if ($isLatest && ($latestVersions[trim((string)$item->year)] ?? '1') !== '1')
                                        <div class="mt-1"><span class="badge badge-info">Latest version</span></div>
                                    @endif
                                </div>
                            </div>

                            <div class="small text-muted">
                                @if ($tag !== '')
                                    <span class="mr-2" title="Saved on every row submitted to this plan"><i class="fas fa-tag mr-1" aria-hidden="true"></i>Annual tag <b>{{ $tag }}</b></span>
                                @endif
                                @if ((string)$item->year === $thisYear)
                                    <span class="badge badge-warning">Current calendar year</span>
                                @endif
                            </div>

                            <div class="row text-center border-top pt-3 mt-3">
                                @if ($stats)
                                    <div class="col-6">
                                        <div class="h5 mb-0">{{ number_format($stats['items']) }}</div>
                                        <div class="text-muted small">{{ \Illuminate\Support\Str::plural('Item', $stats['items']) }}</div>
                                    </div>
                                    <div class="col-6">
                                        <div class="h5 mb-0">{{ number_format($stats['budget'], 2) }}</div>
                                        <div class="text-muted small">Budget (ZMW)</div>
                                    </div>
                                    @if ($stats['last'])
                                        <div class="col-12 text-muted small mt-2">Last submission {{ $stats['last'] }}</div>
                                    @endif
                                @else
                                    <div class="col-12 text-muted small">Nothing submitted yet</div>
                                @endif
                            </div>
                        </div>

                        <div class="card-footer bg-white d-flex">
                            @if ($canAdd)
                                <a class="btn btn-outline-secondary mr-2" href="{{ route('budget.edit', $item->id) }}" title="Edit this plan" aria-label="Edit {{ $item->year }} version {{ $item->version }}">
                                    <i class="fas fa-edit" aria-hidden="true"></i>
                                </a>
                            @endif
                            @if ($current)
                                <a class="btn btn-success btn-block" href="{{ route('submission.article.index') }}">
                                    Open submissions <i class="fas fa-arrow-right ml-1" aria-hidden="true"></i>
                                </a>
                            @else
                                <button type="button"
                                        class="btn btn-outline-success btn-block"
                                        wire:click="select({{ $item->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="select({{ $item->id }})">
                                    <span wire:loading.remove wire:target="select({{ $item->id }})">Use this plan</span>
                                    <span wire:loading wire:target="select({{ $item->id }})">
                                        <i class="fas fa-sync-alt fa-spin mr-1" aria-hidden="true"></i> Switching…
                                    </span>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($dataset->hasPages())
            <div class="d-flex justify-content-center">
                {{ $dataset->links() }}
            </div>
        @endif
    @endif
</div>

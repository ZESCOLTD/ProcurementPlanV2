<div>
    @if ($empty)
        {{-- nothing submitted yet: the profile card above already says so --}}
    @else
        @php $kindLabels = ['article' => 'Articles', 'account' => 'Accounts', 'project' => 'Projects']; @endphp

        <div>
            <div class="card-body pb-2">
                @if ($message)
                    <div class="alert alert-success py-2" wire:key="msg">{{ $message }}</div>
                @endif
                @if ($failure)
                    <div class="alert alert-danger py-2" wire:key="fail">{{ $failure }}</div>
                @endif

                @if ($plans === [])
                    <p class="text-muted mb-0">{{ $isOwn ? 'You have' : 'This person has' }} no submissions left.</p>
                @else
                    <p class="text-muted small mb-2">
                        Pick a plan to see only that plan&rsquo;s submissions, then tick the ones to remove.
                        Deleting is permanent: removed items disappear from every list, total and export.
                    </p>

                    <div class="table-responsive mb-3">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="thead-light">
                            <tr>
                                <th>Plan</th>
                                <th class="text-right">Items</th>
                                @foreach ($kinds as $kind)
                                    <th class="text-right">{{ $kindLabels[$kind] ?? ucfirst($kind) }}</th>
                                @endforeach
                                <th class="text-right">Budget</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr class="{{ $plan === '' ? 'table-success' : '' }}" wire:key="plan-all">
                                <td><b>All plans</b></td>
                                <td class="text-right">{{ number_format($planTotals['items']) }}</td>
                                @foreach ($kinds as $kind)
                                    <td class="text-right">{{ number_format($planTotals['kinds'][$kind] ?? 0) }}</td>
                                @endforeach
                                <td class="text-right">{{ number_format($planTotals['budget'], 2) }}</td>
                                <td class="text-right">
                                    <button type="button" class="btn btn-xs btn-outline-success" wire:click="choosePlan('')"
                                            @disabled($plan === '')>{{ $plan === '' ? 'Showing' : 'Show' }}</button>
                                </td>
                            </tr>
                            @foreach ($plans as $item)
                                <tr class="{{ $plan === $item['key'] ? 'table-success' : '' }}" wire:key="plan-{{ $item['key'] }}">
                                    <td>{{ $item['year'] !== '' ? $item['year'] : '—' }}
                                        @if ($item['version'] !== '')<span class="text-muted">(version {{ $item['version'] }})</span>@endif
                                    </td>
                                    <td class="text-right">{{ number_format($item['items']) }}</td>
                                    @foreach ($kinds as $kind)
                                        <td class="text-right">{{ number_format($item['kinds'][$kind] ?? 0) }}</td>
                                    @endforeach
                                    <td class="text-right">{{ number_format($item['budget'], 2) }}</td>
                                    <td class="text-right">
                                        <button type="button" class="btn btn-xs btn-outline-success"
                                                wire:click="choosePlan(@js($item['key']))"
                                                @disabled($plan === $item['key'])>{{ $plan === $item['key'] ? 'Showing' : 'Show' }}</button>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Filters --}}
                    <div class="form-row align-items-end mb-2">
                        <div class="col-sm-3 mb-2">
                            <label class="small text-muted mb-0">Type</label>
                            <select class="form-control form-control-sm" wire:model.live="scope">
                                <option value="all">Everything</option>
                                @foreach ($kinds as $kind)
                                    <option value="{{ $kind }}">{{ $kindLabels[$kind] ?? ucfirst($kind) }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if ($scopeNow !== 'all')
                            <div class="col-sm-5 mb-2">
                                <label class="small text-muted mb-0">One {{ $scopeNow }} only</label>
                                <select class="form-control form-control-sm" wire:model.live="code">
                                    <option value="">All {{ $isOwn ? 'my' : 'their' }} {{ $scopeNow }}s ({{ count($codes) }})</option>
                                    @foreach ($codes as $option)
                                        <option value="{{ $option['code'] }}">{{ $option['code'] }}{{ $option['name'] !== '' ? ' - ' . $option['name'] : '' }} ({{ $option['items'] }})</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="col mb-2">
                            <label class="small text-muted mb-0">Find by code or description</label>
                            <input type="text" class="form-control form-control-sm" wire:model.live.debounce.500ms="search"
                                   placeholder="One or several codes, or a word from the description">
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center mb-2">
                        <div class="mr-auto mb-1">
                            <b>{{ number_format($total) }}</b> item{{ $total === 1 ? '' : 's' }} in <b>{{ $planLabel }}</b>,
                            budget {{ number_format($budget, 2) }}
                        </div>
                        <div class="mb-1">
                            <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="selectPage" @disabled($total === 0)>Select this page</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="selectEverything" @disabled($total === 0)>Select all {{ number_format($total) }} shown</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="clearSelection" @disabled($selectedCount === 0)>Clear</button>
                            <button type="button" class="btn btn-sm btn-danger" wire:click="confirmDelete" @disabled($selectedCount === 0)>
                                <i class="fas fa-trash-alt mr-1"></i> Delete selected ({{ number_format($selectedCount) }})
                            </button>
                        </div>
                    </div>

                    @if ($confirming)
                        <div class="alert alert-danger" wire:key="confirm">
                            <b>Permanently delete {{ number_format($selectedCount) }} submission{{ $selectedCount === 1 ? '' : 's' }}?</b>
                            <div class="small mb-2">
                                This cannot be undone. The items are removed from the lists, aggregations and exports.
                                @if ($allMatching) That is every item matching what is shown above, on every page. @endif
                            </div>
                            <button type="button" class="btn btn-sm btn-danger" wire:click="deleteItems" wire:loading.attr="disabled" wire:target="deleteItems">
                                <span wire:loading wire:target="deleteItems" class="spinner-border spinner-border-sm mr-1"></span>
                                Yes, delete {{ number_format($selectedCount) }}
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="cancelDelete" wire:loading.attr="disabled" wire:target="deleteItems">Cancel</button>
                        </div>
                    @elseif ($selectedCount > 0)
                        <div class="small text-muted mb-1">
                            {{ number_format($selectedCount) }} selected{{ $allMatching ? ', across all pages' : '' }}.
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="thead-light">
                            <tr>
                                <th style="width:32px"></th>
                                <th>Type</th>
                                <th>Code</th>
                                <th>Description</th>
                                <th>Plan</th>
                                <th class="text-right">Budget</th>
                                <th>Added</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse ($rows as $item)
                                <tr wire:key="row-{{ $item['id'] }}" class="{{ $allMatching || in_array($item['id'], $selected, true) ? 'table-active' : '' }}">
                                    <td><input type="checkbox" value="{{ $item['id'] }}" wire:model.live="selected"></td>
                                    <td>{{ ucfirst($item['kind']) }}</td>
                                    <td>{{ $item['code'] !== '' ? $item['code'] : '—' }}</td>
                                    <td>{{ Str::limit($item['description'], 60) ?: '—' }}
                                        @if ($item['unit'] !== '')<div class="text-muted small">{{ $item['unit'] }}</div>@endif
                                    </td>
                                    <td class="text-nowrap">{{ $item['plan'] }}</td>
                                    <td class="text-right">{{ number_format($item['budget'], 2) }}</td>
                                    <td class="text-nowrap">{{ $item['at']?->format('d M Y') ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-3">Nothing matches these filters.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-2">{{ $rows->links() }}</div>
                @endif
            </div>
        </div>
    @endif
</div>

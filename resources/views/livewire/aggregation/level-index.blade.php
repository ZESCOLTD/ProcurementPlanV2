<div>
    @if ($message = Session::get('message'))
        <div class="alert alert-success alert-dismissible" role="status">
            {{ $message }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Dismiss message">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @php
        $scopeLabels = ['codeGroup' => 'Group', 'codeSubGroup' => 'Sub group', 'codeClass' => 'Class', 'codeArticle' => 'Article'];
        $hasUnits = $aggregation->hasUnitFilters();
        $hasDirectorate = $aggregation->hasDirectorateFilter();
        $hasPlan = $aggregation->hasPlanFilter();
        $resultUpdates = 'searchTerm, plan, useSelectedPlan, searchTermBusinessUnit, searchTermCostUnit, searchTermDirectorate, sort, clearFilters, gotoPage, nextPage, previousPage';
        $columnCount = count($columns) + ($drillLabel ? 1 : 0);
        $quantity = fn ($value) => is_numeric($value) ? rtrim(rtrim(number_format((float) $value, 2), '0'), '.') : '—';
        $money = fn ($value) => is_numeric($value) ? number_format((float) $value, 2) : '—';
        $lowerTitle = strtolower($title);
    @endphp

    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
        <div class="mr-3 mb-2">
            <h2 class="h4 font-weight-bold mb-1">{{ $heading }}: {{ $lowerTitle }}</h2>
            <div class="text-muted">{{ $planLabel }}{{ $scopeDirectorate !== '' ? ' · ' . $scopeDirectorate : '' }}</div>
            @if ($scope)
                <div class="small">
                    @foreach ($scope as $parameter => $code)
                        <span class="badge badge-light border mr-1">{{ $scopeLabels[$parameter] }} {{ $code }}</span>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="d-flex flex-wrap align-items-center">
            @if ($backUrl)
                <a class="btn btn-outline-secondary mr-2 mb-2" href="{{ $backUrl }}">
                    <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Back
                </a>
            @endif
            <button type="button" class="btn btn-outline-success mb-2"
                    wire:click="download" wire:loading.attr="disabled" wire:target="download">
                <i class="fas fa-file-export mr-1" wire:loading.remove wire:target="download" aria-hidden="true"></i>
                <span wire:loading.remove wire:target="download">Download Excel</span>
                <span wire:loading wire:target="download"><i class="fas fa-sync-alt fa-spin mr-1" aria-hidden="true"></i>Downloading…</span>
            </button>
        </div>
    </div>

    @if ($hasPlan)
        @include('livewire.aggregation.partials.plan-bar')
    @endif

    <div class="row">
        @foreach ([
            'Budget for matching ' . $lowerTitle => ['fa-coins', 'ZMW ' . number_format($budgetTotal, 2)],
            'Matching ' . $lowerTitle => ['fa-list-ul', number_format($dataset->total())],
        ] as $label => [$icon, $value])
            <div class="col-sm-6">
                <div class="card card-outline card-success shadow-sm mb-3">
                    <div class="card-body d-flex align-items-center justify-content-between py-3">
                        <div class="text-break">
                            <div class="text-muted">{{ $label }}</div>
                            <div class="h4 font-weight-bold mb-0" style="font-variant-numeric: tabular-nums;">{{ $value }}</div>
                        </div>
                        <span class="rounded-circle bg-light text-success p-3 ml-3" aria-hidden="true">
                            <i class="fas fa-fw {{ $icon }}"></i>
                        </span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <section class="card shadow-sm" aria-label="{{ $heading }} {{ $lowerTitle }}">
        <div class="card-header bg-light pt-3 pb-2">
            <div class="row align-items-end">
                <div class="col-sm-6 {{ $hasUnits ? 'col-lg-3' : 'col-lg-4' }} mb-2">
                    <label class="mb-1" for="aggregation-search">{{ $searchLabel }}</label>
                    <div class="input-group">
                        <input id="aggregation-search" type="search" class="form-control" autocomplete="off"
                               placeholder="{{ $searchExample }}"
                               wire:model.live.debounce.500ms="searchTerm">
                        <div class="input-group-append" wire:loading wire:target="searchTerm">
                            <span class="input-group-text"><i class="fas fa-sync-alt fa-spin" aria-hidden="true"></i></span>
                        </div>
                    </div>
                    @if (($filterCounts['searchTerm'] ?? 0) > 1)
                        <small class="text-success">{{ number_format($filterCounts['searchTerm']) }} values</small>
                    @endif
                </div>

                @if ($hasUnits)
                    @foreach ([
                        'searchTermBusinessUnit' => ['Business unit code or name', 'e.g. 1409100, 1501400'],
                        'searchTermCostUnit' => ['Cost unit code or name', 'e.g. 1409101, 1501402'],
                    ] as $field => [$label, $placeholder])
                        <div class="col-sm-6 col-lg-3 mb-2">
                            <label class="mb-1" for="aggregation-{{ $field }}">{{ $label }}</label>
                            <input id="aggregation-{{ $field }}" type="search" class="form-control" autocomplete="off"
                                   placeholder="{{ $placeholder }}"
                                   wire:model.live.debounce.500ms="{{ $field }}">
                            @if (($filterCounts[$field] ?? 0) > 1)
                                <small class="text-success">{{ number_format($filterCounts[$field]) }} values</small>
                            @endif
                        </div>
                    @endforeach
                @endif

                @if ($hasDirectorate && $scopeDirectorate !== '')
                    <div class="col-sm-6 col-lg-3 mb-2">
                        <span class="d-block mb-1">Directorate</span>
                        <div class="form-control bg-light text-truncate" title="Chosen in the top bar">{{ $scopeDirectorate }}</div>
                        <small class="text-muted">Change it in the top bar</small>
                    </div>
                @elseif ($hasDirectorate)
                    <div class="col-sm-6 col-lg-3 mb-2">
                        <label class="mb-1" for="aggregation-directorate">Directorate</label>
                        <select id="aggregation-directorate" class="form-control" wire:model.live="searchTermDirectorate">
                            <option value="">All directorates</option>
                            @foreach ($directorates as $name)
                                <option value="{{ $name }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="col-sm-6 col-lg-3 mb-2">
                    <x-sort-select :options="$sortOptions" id="aggregation-sort" wire:model.live="sort" />
                </div>

                <div class="col-sm-6 col-lg-auto mb-2">
                    <button type="button" class="btn btn-outline-secondary" wire:click="clearFilters"
                            @disabled(!$hasFilters)>Clear filters</button>
                </div>
            </div>

            <div class="small text-muted mb-2">
                Type one value, or several separated by commas or spaces. Paste a column from Excel to filter by many.
                End a value with <code>*</code> to match the start (e.g. <code>01*</code>).
                The Excel download holds everything these filters match, in the order chosen, not just this page.
            </div>
        </div>

        <div class="table-responsive" style="max-height: 65vh;" tabindex="0" role="region"
             aria-label="Scrollable {{ $lowerTitle }} table">
            <table class="table table-head-fixed table-hover mb-0">
                <thead>
                    <tr class="text-nowrap">
                        @foreach ($columns as $column)
                            <th scope="col" class="{{ ($column['align'] ?? '') === 'right' ? 'text-right' : '' }}">{{ $column['label'] }}</th>
                        @endforeach
                        @if ($drillLabel)
                            <th scope="col" class="text-right">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dataset as $item)
                        @php $drillUrl = $aggregation->drillUrl($item); @endphp
                        <tr wire:key="aggregation-{{ $level }}-{{ $dataset->currentPage() }}-{{ $loop->index }}">
                            @foreach ($columns as $column)
                                @php $keys = $column['keys']; @endphp
                                @switch($column['type'])
                                    @case('plan')
                                        <td class="text-nowrap">
                                            {{ filled($item->annual_tag) ? $item->annual_tag : '—' }}
                                            @if (filled($item->version))
                                                <div class="small text-muted">version {{ $item->version }}</div>
                                            @endif
                                        </td>
                                        @break

                                    @case('pair')
                                        @php
                                            $code = $item->{$keys[0]} ?? null;
                                            $description = $item->{$keys[1]} ?? null;
                                        @endphp
                                        <td>
                                            @if (filled($code))
                                                <span class="badge badge-light border">{{ $code }}</span>
                                            @endif
                                            <div>
                                                @if (!empty($column['drill']) && $drillUrl)
                                                    <a href="{{ $drillUrl }}">{{ filled($description) ? $description : ($drillLabel ?? 'Open') }}</a>
                                                @else
                                                    {{ filled($description) ? $description : (filled($code) ? '' : '—') }}
                                                @endif
                                            </div>
                                        </td>
                                        @break

                                    @case('code')
                                        <td>
                                            @if (filled($item->{$keys[0]} ?? null))
                                                <span class="badge badge-light border">{{ $item->{$keys[0]} }}</span>
                                            @else
                                                <span class="text-muted">Not specified</span>
                                            @endif
                                        </td>
                                        @break

                                    @case('share')
                                        @php $share = $budgetTotal > 0 ? round((float) ($item->{$keys[0]} ?? 0) / $budgetTotal * 100, 1) : 0; @endphp
                                        <td style="min-width: 120px;">
                                            <div class="d-flex align-items-center">
                                                <div class="progress flex-grow-1 mr-2" style="height: 6px;">
                                                    <div class="progress-bar bg-success" role="progressbar" style="width: {{ min(100, $share) }}%"
                                                         aria-valuenow="{{ $share }}" aria-valuemin="0" aria-valuemax="100"></div>
                                                </div>
                                                <span class="small text-muted text-nowrap">{{ $share }}%</span>
                                            </div>
                                        </td>
                                        @break

                                    @case('number')
                                        <td class="text-right text-nowrap" style="font-variant-numeric: tabular-nums;">{{ $quantity($item->{$keys[0]} ?? null) }}</td>
                                        @break

                                    @case('money')
                                        <td class="text-right text-nowrap {{ $keys[0] === 'budget_amount' ? 'font-weight-bold' : '' }}" style="font-variant-numeric: tabular-nums;">
                                            {{ $money($item->{$keys[0]} ?? null) }}
                                        </td>
                                        @break

                                    @case('currency')
                                        <td>{{ filled($item->{$keys[0]} ?? null) ? $item->{$keys[0]} : 'ZMW' }}</td>
                                        @break

                                    @default
                                        <td>{{ filled($item->{$keys[0]} ?? null) ? $item->{$keys[0]} : '—' }}</td>
                                @endswitch
                            @endforeach

                            @if ($drillLabel)
                                <td class="text-right text-nowrap">
                                    @if ($drillUrl)
                                        <a class="btn btn-sm btn-outline-success" href="{{ $drillUrl }}">
                                            <i class="fas fa-eye mr-1" aria-hidden="true"></i>{{ $drillLabel }}
                                        </a>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $columnCount }}" class="text-center py-5">
                                <i class="fas fa-search text-muted mb-3" aria-hidden="true"></i>
                                <div class="font-weight-bold">
                                    {{ $hasFilters ? 'No ' . $lowerTitle . ' match these filters' : 'No ' . $lowerTitle . ' found' }}
                                </div>
                                @if ($hasFilters)
                                    <button type="button" class="btn btn-sm btn-outline-secondary mt-2" wire:click="clearFilters">
                                        Clear filters
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer bg-white d-flex flex-wrap align-items-center justify-content-between">
            <div class="small text-muted mr-3" role="status">
                <span wire:loading.remove wire:target="{{ $resultUpdates }}">
                    @if ($dataset->count())
                        Showing {{ number_format($dataset->firstItem()) }}–{{ number_format($dataset->lastItem()) }}
                        of {{ number_format($dataset->total()) }}
                    @else
                        {{ number_format($dataset->total()) }} matching {{ $lowerTitle }}
                    @endif
                </span>
                <span wire:loading wire:target="{{ $resultUpdates }}">Updating results…</span>
            </div>

            @if ($dataset->hasPages())
                <div class="mt-2 mt-sm-0">{{ $dataset->links() }}</div>
            @endif
        </div>
    </section>
</div>

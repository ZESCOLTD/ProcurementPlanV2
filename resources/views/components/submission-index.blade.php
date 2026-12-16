@props([
    'kind', 'title', 'codeLabel', 'dataset', 'budgetTotal', 'hasSearchFilters',
    'filterCounts' => [], 'filtersTooLong' => false, 'sortOptions' => [],
    'classification' => [], 'editRoute' => null, 'uploadRoute' => null, 'templateRoute' => null,
    'types' => [], 'directorates' => [],
])

@php
    // kind "all" is the combined list: each row is an article, account or project and says which.
    $isAll = $kind === 'all';
    $rowKindOf = fn ($item) => filled($item->article_code) ? 'article' : (filled($item->account_code) ? 'account' : 'project');
    $typeBadges = ['article' => 'badge-primary', 'account' => 'badge-info', 'project' => 'badge-warning'];
    $activeClassification = array_filter($classification, 'filled');
    $resultUpdates = 'searchTerm, searchTermBusinessUnit, searchTermCostUnit, searchTermDirectorate, searchTermStaff, searchType, sort, clearFilters, filterByStaff, gotoPage, nextPage, previousPage';
    $columnCount = 7 + ($editRoute ? 1 : 0) + ($isAll ? 1 : 0);
    $scopeDirectorate = \App\Support\ActiveScope::directorate();
    $scopePlanLabel = \App\Support\Aggregation::planLabel(\App\Support\ActiveScope::plan());
@endphp

<div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
    <div class="mr-3 mb-2">
        <h2 class="h4 font-weight-bold mb-1">{{ $title }}</h2>
        <div class="small text-muted mb-2">
            Plan {{ $scopePlanLabel }}{{ $scopeDirectorate !== '' ? ' · ' . $scopeDirectorate : ' · all directorates' }}
        </div>
        <nav class="nav nav-pills" aria-label="Submission lists">
            @foreach (['all' => 'All', 'article' => 'Articles', 'account' => 'Accounts', 'project' => 'Projects'] as $list => $label)
                <a class="nav-link py-1 px-3 mr-1 {{ $list === $kind ? 'active bg-success' : 'text-secondary' }}"
                   href="{{ route('submission.' . $list . '.index') }}"
                   @if ($list === $kind) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </div>

    <div class="d-flex flex-wrap align-items-center">{{ $actions }}</div>
</div>

<div class="row">
    @foreach ([
        'Budget for matching items' => ['fa-coins', 'ZMW ' . number_format($budgetTotal, 2)],
        'Matching items' => ['fa-list-ul', number_format($dataset->total())],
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

<section class="card shadow-sm" aria-label="{{ $title }} results">
    <div class="card-header bg-light pt-3 pb-2">
        <div class="row align-items-end">
            @foreach ([
                'searchTerm' => [$codeLabel, 'e.g. ' . ($kind === 'all' ? 'A1001, 5100, P-01' : ($kind === 'article' ? 'A1001, A1002' : ($kind === 'account' ? '5100, 5200' : 'P-01, P-02')))],
                'searchTermBusinessUnit' => ['Business unit code', 'e.g. 1409100, 1501400, 1501401'],
                'searchTermCostUnit' => ['Cost unit code', 'e.g. 1409101, 1501402'],
                'searchTermStaff' => ['Uploaded by (staff no.)', 'e.g. 76285, 80311'],
            ] as $field => [$label, $placeholder])
                @php $values = $filterCounts[$field] ?? 0; @endphp
                <div class="col-sm-6 col-lg-3 mb-2">
                    <label class="mb-1" for="{{ $kind }}-filter-{{ $field }}">{{ $label }}</label>
                    <input id="{{ $kind }}-filter-{{ $field }}" class="form-control" type="search"
                           placeholder="{{ $placeholder }}" autocomplete="off"
                           wire:model.live.debounce.500ms="{{ $field }}">
                    @if ($values > 1)
                        <small class="text-success">{{ number_format($values) }} values</small>
                    @endif
                </div>
            @endforeach

            <div class="col-sm-6 col-lg-3 mb-2">
                @if ($scopeDirectorate !== '')
                    <span class="d-block mb-1">Directorate</span>
                    <div class="form-control bg-light text-truncate" title="Chosen in the top bar">{{ $scopeDirectorate }}</div>
                    <small class="text-muted">Change it in the top bar</small>
                @else
                    <label class="mb-1" for="{{ $kind }}-filter-searchTermDirectorate">Directorate</label>
                    <select id="{{ $kind }}-filter-searchTermDirectorate" class="form-control" wire:model.live="searchTermDirectorate">
                        <option value="">All directorates</option>
                        @foreach ($directorates as $directorate)
                            <option value="{{ $directorate }}">{{ $directorate }}</option>
                        @endforeach
                    </select>
                @endif
            </div>

            @if ($isAll)
                <div class="col-sm-6 col-lg-3 mb-2">
                    <label class="mb-1" for="{{ $kind }}-filter-searchType">Type</label>
                    <select id="{{ $kind }}-filter-searchType" class="form-control" wire:model.live="searchType">
                        <option value="">All types</option>
                        @foreach ($types as $type => $typeLabel)
                            <option value="{{ $type }}">{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($sortOptions)
                <div class="col-sm-6 col-lg-3 mb-2">
                    <x-sort-select :options="$sortOptions" :id="$kind . '-filter-sort'" wire:model.live="sort" />
                </div>
            @endif
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
            <div class="small text-muted mr-3 mb-1">
                Type one value, or several separated by commas or spaces. Paste a column from Excel to filter by many.
                End a value with <code>*</code> to match the start (e.g. <code>1409*</code>).
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm mb-1" wire:click="clearFilters"
                    @disabled(!$hasSearchFilters)>Clear filters</button>
        </div>

        @if ($filtersTooLong)
            <div class="alert alert-warning py-2 small mb-2" role="alert">
                Only the first {{ number_format(\App\Support\ListFilter::LIMIT) }} values of a box are used. Split a longer list into two searches.
            </div>
        @endif

        @if ($activeClassification)
            <div class="small mb-2">
                @foreach ($activeClassification as $label => $code)
                    <span class="badge badge-light border mr-1">{{ $label }} {{ $code }}</span>
                @endforeach
            </div>
        @endif
    </div>

    <div class="position-relative">
    {{-- Spinner over the table while a filter, sort or page change is being applied --}}
    <div wire:loading.flex wire:target="{{ $resultUpdates }}"
         class="align-items-start justify-content-center position-absolute w-100 h-100"
         style="top: 0; left: 0; z-index: 5; background: rgba(255, 255, 255, 0.7); padding-top: 6rem;" role="status">
        <div class="text-center text-success">
            <i class="fas fa-spinner fa-spin fa-3x" aria-hidden="true"></i>
            <div class="font-weight-bold mt-2">Applying filters…</div>
        </div>
    </div>

    <div class="table-responsive" style="max-height: 65vh;" tabindex="0" role="region" aria-label="Scrollable {{ strtolower($title) }} table">
        <table class="table table-head-fixed table-hover mb-0">
            <thead>
                <tr class="text-nowrap">
                    @if ($isAll)
                        <th scope="col">Type</th>
                    @endif
                    <th scope="col">{{ $codeLabel }}</th>
                    <th scope="col" class="text-wrap" style="min-width: 13rem; width: 38%;">Procurement description</th>
                    <th scope="col">Business unit</th>
                    <th scope="col">Cost unit</th>
                    <th scope="col" class="text-right">Quantity</th>
                    <th scope="col" class="text-right">Unit cost (ZMW)</th>
                    <th scope="col" class="text-right">Budget (ZMW)</th>
                    @if ($editRoute)
                        <th scope="col" class="text-right">Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($dataset as $item)
                    @php
                        $rowKind = $isAll ? $rowKindOf($item) : $kind;
                        $rowCode = $item->{$rowKind . '_code'};
                        $rowEditRoute = $editRoute && $isAll ? 'submission.' . $rowKind . '.edit' : $editRoute;

                        // quantity x unit cost should equal the budget; flag it when it is off by more than 1% and ZMW 1 (same rule as the Analysis page).
                        $expected = filled($item->quantity) && filled($item->unit_cost) ? (float) $item->quantity * (float) $item->unit_cost : null;
                        $difference = $expected !== null && filled($item->budget_amount) ? (float) $item->budget_amount - $expected : null;
                        $mismatch = $difference !== null && abs($difference) > 1 && abs($difference) > 0.01 * max(abs($expected), abs((float) $item->budget_amount));
                    @endphp
                    <tr wire:key="submission-{{ $kind }}-{{ $item->getKey() }}">
                        @if ($isAll)
                            <td class="align-middle">
                                <span class="badge {{ $typeBadges[$rowKind] }}">{{ ucfirst($rowKind) }}</span>
                            </td>
                        @endif
                        <th scope="row" class="font-weight-normal">
                            <span class="badge badge-light border">{{ $rowCode }}</span>
                            @if ($rowKind === 'article' && filled($item->article_description))
                                <div class="small mt-1">{{ $item->article_description }}</div>
                            @endif
                            @if (filled($item->created_by_name) || filled($item->created_by_man_no))
                                <button type="button" class="btn btn-link btn-sm p-0 mt-1 text-left text-muted"
                                        wire:click="filterByStaff({{ $item->getKey() }})"
                                        title="Show everything uploaded by this person">
                                    <i class="far fa-user mr-1" aria-hidden="true"></i>{{ filled($item->created_by_name) ? $item->created_by_name : $item->created_by_man_no }}
                                </button>
                            @endif
                        </th>
                        <td class="text-break">
                            {{ filled($item->procurement_description) ? $item->procurement_description : '—' }}
                            <details class="small mt-2">
                                <summary class="text-primary">Item details</summary>
                                <dl class="border-left bg-light pl-3 py-2 mt-2 mb-0">
                                    @foreach ([
                                        'Budget year' => filled($item->budget_year) ? $item->budget_year : null,
                                        'Annual tag' => \App\Support\BudgetStamp::tagFor($item->budget_year ?? null, $item->budget_version ?? null, $item->annual_tag),
                                        'Version' => $item->version,
                                        ...($rowKind === 'article' ? [
                                            'Group' => implode(' · ', array_filter([$item->code_group, $item->code_group_description], 'filled')),
                                            'Subgroup' => implode(' · ', array_filter([$item->code_subgroup, $item->code_sub_group_description], 'filled')),
                                            'Class' => implode(' · ', array_filter([$item->code_class, $item->code_class_description], 'filled')),
                                        ] : []),
                                        'Quantity' => $item->quantity,
                                        'Unit cost' => filled($item->unit_cost) ? 'ZMW ' . number_format($item->unit_cost, 2) : null,
                                        'Tender advertised' => $item->tender_advertised_at?->format('d M Y'),
                                        'Contract execution' => $item->contract_execution_at?->format('d M Y'),
                                        'Contract completion' => $item->contract_completion_at?->format('d M Y'),
                                        'Contract duration' => $item->contract_duration,
                                        'Uploaded by' => filled($item->created_by_man_no) || filled($item->created_by_name)
                                            ? trim($item->created_by_name . ' (' . $item->created_by_man_no . ')')
                                            : null,
                                    ] as $label => $value)
                                        <dt>{{ $label }}</dt>
                                        <dd class="mb-2">{{ filled($value) ? $value : '—' }}</dd>
                                    @endforeach
                                </dl>
                            </details>
                        </td>
                        @foreach ([[$item->bu_name, $item->bu_code], [$item->cc_name, $item->cc_code]] as [$name, $code])
                            <td>
                                <div>{{ filled($name) ? $name : '—' }}</div>
                                <div class="small text-muted">{{ filled($code) ? $code : '—' }}</div>
                            </td>
                        @endforeach
                        <td class="text-right text-nowrap" style="font-variant-numeric: tabular-nums;">
                            {{ filled($item->quantity) ? rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') : '—' }}
                        </td>
                        <td class="text-right text-nowrap" style="font-variant-numeric: tabular-nums;">
                            {{ filled($item->unit_cost) ? number_format($item->unit_cost, 2) : '—' }}
                        </td>
                        <td class="text-right text-nowrap font-weight-bold {{ $mismatch ? 'text-danger' : '' }}" style="font-variant-numeric: tabular-nums;">
                            {{ filled($item->budget_amount) ? number_format($item->budget_amount, 2) : '—' }}
                            @if ($mismatch)
                                <div class="small font-weight-normal" title="Quantity x unit cost = {{ number_format($expected, 2) }}, the budget is {{ number_format($difference, 2) }} {{ $difference > 0 ? 'higher' : 'lower' }}">
                                    <i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i>Expected {{ number_format($expected, 2) }}
                                </div>
                            @endif
                        </td>
                        @if ($editRoute)
                            <td class="text-right">
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route($rowEditRoute, $item) }}"
                                   aria-label="Edit {{ $rowKind }} {{ $rowCode }}"><i class="fas fa-pen mr-1" aria-hidden="true"></i>Edit</a>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $columnCount }}" class="text-center py-5">
                            <i class="fas fa-search text-muted mb-3" aria-hidden="true"></i>
                            <p class="font-weight-bold mb-0">
                                {{ $hasSearchFilters || $activeClassification
                                    ? 'No items match these filters'
                                    : ($isAll ? 'Nothing has been submitted yet' : 'No ' . strtolower($title) . ' have been submitted') }}
                            </p>
                            @if ($hasSearchFilters)
                                <button type="button" class="btn btn-link btn-sm" wire:click="clearFilters">Clear filters</button>
                            @elseif ($uploadRoute && !$activeClassification)
                                <p class="text-muted small mb-3">Fill in the Excel template and upload it, or add items one by one.</p>
                                <a class="btn btn-success btn-sm" href="{{ route($uploadRoute) }}">
                                    <i class="fas fa-file-import mr-1" aria-hidden="true"></i> Upload from Excel
                                </a>
                                @if ($templateRoute)
                                    <a class="btn btn-outline-secondary btn-sm ml-1" href="{{ route($templateRoute) }}">
                                        <i class="fas fa-download mr-1" aria-hidden="true"></i> Download template
                                    </a>
                                @endif
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    </div>

    <div class="card-footer bg-white d-flex flex-wrap align-items-center justify-content-between">
        <div class="small text-muted mr-3" role="status">
            <span wire:loading.remove wire:target="{{ $resultUpdates }}">
                @if ($dataset->count())
                    Showing {{ number_format($dataset->firstItem()) }}–{{ number_format($dataset->lastItem()) }}
                    of {{ number_format($dataset->total()) }}
                @else
                    {{ number_format($dataset->total()) }} matching items
                @endif
            </span>
            <span wire:loading wire:target="{{ $resultUpdates }}"><i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i>Updating results…</span>
        </div>

        @if ($dataset->hasPages())
            <div class="mt-2 mt-sm-0">{{ $dataset->links() }}</div>
        @endif
    </div>
</section>

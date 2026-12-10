@props([
    'kind', 'title', 'codeLabel', 'dataset', 'budgetTotal', 'hasSearchFilters',
    'classification' => [], 'editRoute' => null, 'uploadRoute' => null, 'templateRoute' => null,
])

@php
    $codeAttribute = $kind . '_code';
    $activeClassification = array_filter($classification, 'filled');
    $resultUpdates = 'searchTerm, searchTermBusinessUnit, searchTermCostUnit, clearFilters, gotoPage, nextPage, previousPage';
@endphp

<div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
    <div class="mr-3 mb-2">
        <h2 class="h4 font-weight-bold mb-2">{{ $title }}</h2>
        <nav class="nav nav-pills" aria-label="Submission lists">
            @foreach (['article' => 'Articles', 'account' => 'Accounts', 'project' => 'Projects'] as $list => $label)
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
                'searchTerm' => $codeLabel,
                'searchTermBusinessUnit' => 'Business unit code',
                'searchTermCostUnit' => 'Cost unit code',
            ] as $field => $label)
                <div class="col-sm-6 col-lg-3 mb-2">
                    <label class="mb-1" for="{{ $kind }}-filter-{{ $field }}">{{ $label }}</label>
                    <input id="{{ $kind }}-filter-{{ $field }}" class="form-control" type="search"
                           wire:model.live.debounce.500ms="{{ $field }}">
                </div>
            @endforeach

            <div class="col-sm-6 col-lg-3 mb-2">
                <button type="button" class="btn btn-outline-secondary" wire:click="clearFilters"
                        @disabled(!$hasSearchFilters)>Clear filters</button>
            </div>
        </div>

        @if ($activeClassification)
            <div class="small mb-2">
                @foreach ($activeClassification as $label => $code)
                    <span class="badge badge-light border mr-1">{{ $label }} {{ $code }}</span>
                @endforeach
            </div>
        @endif
    </div>

    <div class="table-responsive" style="max-height: 65vh;" tabindex="0" role="region" aria-label="Scrollable {{ strtolower($title) }} table">
        <table class="table table-head-fixed table-hover mb-0">
            <thead>
                <tr class="text-nowrap">
                    <th scope="col">{{ $codeLabel }}</th>
                    <th scope="col" class="text-wrap" style="min-width: 13rem; width: 38%;">Procurement description</th>
                    <th scope="col">Business unit</th>
                    <th scope="col">Cost unit</th>
                    <th scope="col" class="text-right">Budget (ZMW)</th>
                    @if ($editRoute)
                        <th scope="col" class="text-right">Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($dataset as $item)
                    <tr wire:key="submission-{{ $kind }}-{{ $item->getKey() }}">
                        <th scope="row" class="font-weight-normal">
                            <span class="badge badge-light border">{{ $item->{$codeAttribute} }}</span>
                            @if ($kind === 'article' && filled($item->article_description))
                                <div class="small mt-1">{{ $item->article_description }}</div>
                            @endif
                        </th>
                        <td class="text-break">
                            {{ filled($item->procurement_description) ? $item->procurement_description : '—' }}
                            <details class="small mt-2">
                                <summary class="text-primary">Item details</summary>
                                <dl class="border-left bg-light pl-3 py-2 mt-2 mb-0">
                                    @foreach ([
                                        'Budget year' => filled($item->budget_year) ? $item->budget_year : null,
                                        'Annual tag' => $item->annual_tag,
                                        'Version' => $item->version,
                                        ...($kind === 'article' ? [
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
                        <td class="text-right text-nowrap font-weight-bold" style="font-variant-numeric: tabular-nums;">
                            {{ filled($item->budget_amount) ? number_format($item->budget_amount, 2) : '—' }}
                        </td>
                        @if ($editRoute)
                            <td class="text-right">
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route($editRoute, $item) }}"
                                   aria-label="Edit {{ $kind }} {{ $item->{$codeAttribute} }}"><i class="fas fa-pen mr-1" aria-hidden="true"></i>Edit</a>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $editRoute ? 6 : 5 }}" class="text-center py-5">
                            <i class="fas fa-search text-muted mb-3" aria-hidden="true"></i>
                            <p class="font-weight-bold mb-0">
                                {{ $hasSearchFilters || $activeClassification
                                    ? 'No items match these filters'
                                    : 'No ' . strtolower($title) . ' have been submitted' }}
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
            <span wire:loading wire:target="{{ $resultUpdates }}">Updating results…</span>
        </div>

        @if ($dataset->hasPages())
            <div class="mt-2 mt-sm-0">{{ $dataset->links() }}</div>
        @endif
    </div>
</section>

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
        $classification = array_filter(['Group' => $codeGroup, 'Subgroup' => $codeSubGroup, 'Class' => $codeClass], 'filled');
        $canGoBack = filled($codeGroup) && filled($codeSubGroup);
    @endphp

    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
        <div class="mr-3 mb-2">
            <h2 class="h4 font-weight-bold mb-1">Corporate aggregation: articles</h2>
            @if ($classification)
                <div class="small">
                    @foreach ($classification as $label => $code)
                        <span class="badge badge-light border mr-1">{{ $label }} {{ $code }}</span>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="d-flex flex-wrap align-items-center">
            @if ($canGoBack)
                <a class="btn btn-outline-secondary mr-2 mb-2"
                   href="{{ route('corporate.group.codeGroup.sub-group.codeSubGroup.class.index', [$codeGroup, $codeSubGroup]) }}">
                    <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Back
                </a>
            @endif
            <button type="button" class="btn btn-outline-success mb-2"
                    wire:click="download" wire:loading.attr="disabled" wire:target="download">
                <i class="fas fa-file-export mr-1" wire:loading.remove wire:target="download" aria-hidden="true"></i>
                <span wire:loading.remove wire:target="download">Export Excel</span>
                <span wire:loading wire:target="download"><i class="fas fa-sync-alt fa-spin mr-1"></i>Exporting…</span>
            </button>
        </div>
    </div>

    <div class="row">
        @foreach ([
            'Budget for matching articles' => ['fa-coins', 'ZMW ' . number_format($budgetTotal, 2)],
            'Matching articles' => ['fa-list-ul', number_format($dataset->total())],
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

    <section class="card shadow-sm" aria-label="Aggregated articles">
        <div class="card-header bg-light pt-3 pb-2">
            <div class="row align-items-end">
                <div class="col-sm-8 col-lg-5 mb-2">
                    <label class="mb-1" for="aggregation-article-search">Article code or description</label>
                    <div class="input-group">
                        <input id="aggregation-article-search" type="search" class="form-control"
                               placeholder="Search articles"
                               wire:model.live.debounce.500ms="searchTerm">
                        <div class="input-group-append" wire:loading wire:target="searchTerm">
                            <span class="input-group-text"><i class="fas fa-sync-alt fa-spin" aria-hidden="true"></i></span>
                        </div>
                    </div>
                </div>
                <div class="col-sm-4 col-lg-3 mb-2">
                    <button type="button" class="btn btn-outline-secondary" wire:click="clearFilters"
                            @disabled(!$hasSearchFilters)>Clear filters</button>
                </div>
            </div>
        </div>

        <div class="table-responsive" style="max-height: 65vh;" tabindex="0" role="region" aria-label="Scrollable articles table">
            <table class="table table-head-fixed table-hover mb-0">
                <thead>
                    <tr class="text-nowrap">
                        <th scope="col">Article</th>
                        <th scope="col">Classification</th>
                        <th scope="col" class="text-right">Quantity</th>
                        <th scope="col" class="text-right">Budget (ZMW)</th>
                        <th scope="col" class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dataset as $item)
                        @php
                            $canDrill = filled($item->code_group) && filled($item->code_subgroup)
                                && filled($item->code_class) && filled($item->article_code);
                            $itemsUrl = $canDrill
                                ? route('corporate.group.codeGroup.sub-group.codeSubGroup.class.codeClass.article.codeArticle.item.index', [$item->code_group, $item->code_subgroup, $item->code_class, $item->article_code])
                                : null;
                        @endphp
                        <tr wire:key="aggregation-article-{{ $item->getKey() ?? $loop->index }}-{{ $item->article_code }}">
                            <th scope="row" class="font-weight-normal">
                                <span class="badge badge-light border">{{ filled($item->article_code) ? $item->article_code : '—' }}</span>
                                <div class="mt-1">
                                    @if ($itemsUrl)
                                        <a href="{{ $itemsUrl }}">{{ filled($item->article_description) ? $item->article_description : 'View items' }}</a>
                                    @else
                                        {{ filled($item->article_description) ? $item->article_description : '—' }}
                                    @endif
                                </div>
                                <div class="small text-muted">
                                    Budget year {{ filled($item->annual_tag) ? $item->annual_tag : '—' }}
                                    @if (filled($item->version)) &middot; version {{ $item->version }} @endif
                                </div>
                            </th>
                            <td class="small">
                                @foreach ([
                                    'Group' => [$item->code_group, $item->code_group_description],
                                    'Subgroup' => [$item->code_subgroup, $item->code_sub_group_description],
                                    'Class' => [$item->code_class, $item->code_class_description],
                                ] as $label => [$code, $description])
                                    <div>
                                        <span class="text-muted">{{ $label }}:</span>
                                        {{ implode(' · ', array_filter([$code, $description], 'filled')) ?: '—' }}
                                    </div>
                                @endforeach
                            </td>
                            <td class="text-right text-nowrap" style="font-variant-numeric: tabular-nums;">
                                {{ is_numeric($item->quantity) ? number_format((float) $item->quantity) : '—' }}
                            </td>
                            <td class="text-right text-nowrap font-weight-bold" style="font-variant-numeric: tabular-nums;">
                                {{ is_numeric($item->budget_amount) ? number_format((float) $item->budget_amount, 2) : '—' }}
                                <div class="small text-muted font-weight-normal">{{ filled($item->currency) ? $item->currency : 'ZMW' }}</div>
                            </td>
                            <td class="text-right">
                                @if ($itemsUrl)
                                    <a class="btn btn-sm btn-outline-success" href="{{ $itemsUrl }}">
                                        <i class="fas fa-eye mr-1" aria-hidden="true"></i>View items
                                    </a>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <i class="fas fa-search text-muted mb-3" aria-hidden="true"></i>
                                <div class="font-weight-bold">No articles found</div>
                                @if ($hasSearchFilters)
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

        @if ($dataset->hasPages())
            <div class="card-footer">
                {{ $dataset->links() }}
            </div>
        @endif
    </section>
</div>

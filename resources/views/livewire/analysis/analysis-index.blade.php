@php
    $money = fn ($value) => $value === null ? '—' : number_format((float) $value, 2);
    $number = fn ($value) => number_format((int) $value);
    $quantity = fn ($value) => $value === null ? '—' : rtrim(rtrim(number_format((float) $value, 2), '0'), '.');
    $badge = ['high' => 'badge-danger', 'medium' => 'badge-warning', 'low' => 'badge-secondary'];
    $kindBadge = ['article' => 'badge-primary', 'account' => 'badge-info', 'project' => 'badge-warning'];
    $summary = $analysis['summary'];
    $flaggedShare = $summary['rows'] > 0 ? round($summary['flagged'] / $summary['rows'] * 100, 1) : 0;
    $tabs = ['overview' => ['Overview', 'fa-chart-pie', null]];
    foreach ($checks as $key => [$label, $icon]) {
        $tabs[$key] = [$label, $icon, $analysis['checks'][$key]['count']];
    }
    $tabs['units'] = ['Business units', 'fa-building', count(array_filter($analysis['units'], fn ($unit) => $unit['flags']))];
    $updates = 'plan, useSelectedPlan, openTab, search, directorate, severity, clearFilters, refreshAnalysis, gotoPage, nextPage, previousPage';
@endphp

<div>
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
        <div class="mr-3 mb-2">
            <h2 class="h4 font-weight-bold mb-1">Submission analysis</h2>
            <div class="text-muted">
                Outliers, mismatches, duplicates and data quality for {{ $planLabel }}
                &middot; {{ $scopeDirectorate !== '' ? $scopeDirectorate : 'all directorates' }}
                &middot; analysed {{ $analysis['generated_at'] }}
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center">
            <button type="button" class="btn btn-outline-secondary mr-2 mb-2" wire:click="refreshAnalysis" wire:loading.attr="disabled">
                <i class="fas fa-sync-alt mr-1" aria-hidden="true"></i> Analyse again
            </button>
            <button type="button" class="btn btn-outline-success mb-2" wire:click="download" wire:loading.attr="disabled" wire:target="download">
                <i class="fas fa-file-download mr-1" wire:loading.remove wire:target="download" aria-hidden="true"></i>
                <span wire:loading.remove wire:target="download">Download {{ $tab === 'overview' ? 'all findings' : 'this list' }}</span>
                <span wire:loading wire:target="download"><i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i>Downloading…</span>
            </button>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center mb-3">
        <div class="form-inline mr-3 mb-1">
            <label class="mr-2 text-muted" for="analysis-plan">Plan</label>
            <select id="analysis-plan" class="form-control form-control-sm" wire:model.live="plan">
                <option value="">All plans</option>
                @foreach ($plans as $option)
                    <option value="{{ $option['value'] }}">{{ $option['label'] }}{{ $option['value'] === $currentPlan ? ' (selected plan)' : '' }}</option>
                @endforeach
            </select>
        </div>
        @if ($plan !== $currentPlan && $currentPlan !== '')
            <button type="button" class="btn btn-sm btn-link mb-1 px-0" wire:click="useSelectedPlan">
                Back to the selected plan ({{ \App\Support\Aggregation::planLabel($currentPlan) }})
            </button>
        @endif
    </div>

    <ul class="nav nav-pills mb-3 flex-wrap" aria-label="Analysis sections">
        @foreach ($tabs as $key => [$label, $icon, $count])
            <li class="nav-item mr-1 mb-1">
                <button type="button" class="nav-link py-1 px-3 {{ $tab === $key ? 'active bg-success' : 'border text-success bg-white' }}"
                        wire:click="openTab('{{ $key }}')" @if ($tab === $key) aria-current="page" @endif>
                    <i class="fas {{ $icon }} mr-1" aria-hidden="true"></i>{{ $label }}
                    @if ($count !== null)
                        <span class="badge {{ $tab === $key ? 'badge-light' : ($count > 0 ? 'badge-danger' : 'badge-secondary') }} ml-1">{{ $number($count) }}</span>
                    @endif
                </button>
            </li>
        @endforeach
    </ul>

    @if ($summary['rows'] === 0)
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <i class="fas fa-inbox fa-2x text-muted mb-3" aria-hidden="true"></i>
                <p class="h5 font-weight-bold mb-1">Nothing has been submitted for {{ $planLabel }}</p>
                <p class="text-muted mb-0">Pick another plan above, or choose "All plans".</p>
            </div>
        </div>
    @else
    <div class="position-relative">
        <div wire:loading.flex wire:target="{{ $updates }}"
             class="align-items-start justify-content-center position-absolute w-100 h-100"
             style="top: 0; left: 0; z-index: 5; background: rgba(255, 255, 255, 0.7); padding-top: 6rem;" role="status">
            <div class="text-center text-success">
                <i class="fas fa-spinner fa-spin fa-3x" aria-hidden="true"></i>
                <div class="font-weight-bold mt-2">Analysing…</div>
            </div>
        </div>

        {{-- ------------------------------------------------------------------ overview --}}
        @if ($tab === 'overview')
            <div class="row">
                @foreach ([
                    ['Rows analysed', $number($summary['rows']), 'fa-list-ul'],
                    ['Total budget', 'ZMW ' . $money($summary['budget']), 'fa-coins'],
                    ['Rows with a finding', $number($summary['flagged']) . ' (' . $flaggedShare . '%)', 'fa-flag'],
                    ['Budget of flagged rows', 'ZMW ' . $money($summary['flaggedBudget']), 'fa-exclamation-triangle'],
                ] as [$label, $value, $icon])
                    <div class="col-sm-6 col-xl-3">
                        <div class="card card-outline card-success shadow-sm mb-3">
                            <div class="card-body d-flex align-items-center justify-content-between py-3">
                                <div class="text-break">
                                    <div class="text-muted">{{ $label }}</div>
                                    <div class="h5 font-weight-bold mb-0" style="font-variant-numeric: tabular-nums;">{{ $value }}</div>
                                </div>
                                <span class="rounded-circle bg-light text-success p-3 ml-3" aria-hidden="true"><i class="fas fa-fw {{ $icon }}"></i></span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="row">
                @foreach ($checks as $key => [$label, $icon, $about])
                    @php $check = $analysis['checks'][$key]; @endphp
                    <div class="col-md-6 col-xl-4">
                        <div class="card shadow-sm mb-3 h-100">
                            <div class="card-body py-3 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="font-weight-bold"><i class="fas fa-fw {{ $icon }} text-success mr-1" aria-hidden="true"></i>{{ $label }}</span>
                                    <button type="button" class="btn btn-link btn-sm p-0" wire:click="openTab('{{ $key }}')">View</button>
                                </div>
                                <div class="h4 font-weight-bold mb-0" style="font-variant-numeric: tabular-nums;">
                                    {{ $number($check['count']) }}
                                    @if ($check['high'] > 0)
                                        <span class="badge badge-danger align-middle ml-1" style="font-size: .6em;">{{ $number($check['high']) }} high</span>
                                    @endif
                                </div>
                                <div class="small text-muted mb-1">ZMW {{ $money($check['budget']) }} involved</div>
                                <div class="small text-muted mt-auto">{{ $about }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($analysis['top'])
                <section class="card shadow-sm mb-3" aria-label="Most serious findings">
                    <div class="card-header bg-light font-weight-bold">Most serious findings</div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead>
                                <tr class="text-nowrap">
                                    <th scope="col">Severity</th>
                                    <th scope="col">Check</th>
                                    <th scope="col">Item</th>
                                    <th scope="col">Business unit</th>
                                    <th scope="col" class="text-right">Budget (ZMW)</th>
                                    <th scope="col">Why</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($analysis['top'] as $finding)
                                    <tr wire:key="top-{{ $finding['check'] }}-{{ $finding['id'] }}">
                                        <td><span class="badge {{ $badge[$finding['severity']] }}">{{ ucfirst($finding['severity']) }}</span></td>
                                        <td class="text-nowrap">{{ $checks[$finding['check']][0] }}</td>
                                        <td>
                                            <span class="badge badge-light border">{{ $finding['code'] }}</span>
                                            <div class="small">{{ \Illuminate\Support\Str::limit($finding['description'], 60) }}</div>
                                        </td>
                                        <td>{{ $finding['bu_name'] ?: '—' }}<div class="small text-muted">{{ $finding['bu'] }}</div></td>
                                        <td class="text-right text-nowrap" style="font-variant-numeric: tabular-nums;">{{ $money($finding['budget']) }}</td>
                                        <td class="small">{{ $finding['reason'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            <div class="row">
                <div class="col-lg-6">
                    <section class="card shadow-sm mb-3" aria-label="Findings by directorate">
                        <div class="card-header bg-light font-weight-bold">Findings by directorate</div>
                        <div class="table-responsive" style="max-height: 360px;">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr class="text-nowrap"><th>Directorate</th><th class="text-right">Rows</th><th class="text-right">Flagged</th><th style="min-width: 120px;">Share flagged</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($analysis['directorates'] as $row)
                                        <tr>
                                            <td>{{ $row['name'] }}</td>
                                            <td class="text-right">{{ $number($row['rows']) }}</td>
                                            <td class="text-right">{{ $number($row['flagged']) }}</td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="progress flex-grow-1 mr-2" style="height: 6px;">
                                                        <div class="progress-bar {{ $row['rate'] >= 25 ? 'bg-danger' : ($row['rate'] >= 10 ? 'bg-warning' : 'bg-success') }}" style="width: {{ min(100, $row['rate']) }}%"></div>
                                                    </div>
                                                    <span class="small text-muted text-nowrap">{{ $row['rate'] }}%</span>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <div class="col-lg-6">
                    <section class="card shadow-sm mb-3" aria-label="Uploaders with most findings">
                        <div class="card-header bg-light font-weight-bold">Uploaders with the most findings</div>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr class="text-nowrap"><th>Uploaded by</th><th class="text-right">Rows</th><th class="text-right">Flagged</th><th class="text-right">Share</th></tr>
                                </thead>
                                <tbody>
                                    @forelse ($analysis['uploaders'] as $row)
                                        <tr>
                                            <td>{{ $row['name'] ?: $row['man_no'] }}<div class="small text-muted">{{ $row['man_no'] }}</div></td>
                                            <td class="text-right">{{ $number($row['rows']) }}</td>
                                            <td class="text-right">{{ $number($row['flagged']) }}</td>
                                            <td class="text-right">{{ $row['rate'] }}%</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center text-muted py-3">Nothing flagged</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>

                    @php $benford = $analysis['benford']; @endphp
                    <section class="card shadow-sm mb-3" aria-label="First-digit test">
                        <div class="card-header bg-light font-weight-bold">First-digit (Benford) test of the amounts</div>
                        <div class="card-body py-3">
                            @if ($benford['verdict'])
                                <p class="small mb-2">
                                    Amounts in natural data tend to start with a 1 about 30% of the time and with a 9 under 5%.
                                    Here the pattern shows <strong>{{ $benford['verdict'] }}</strong>
                                    (mean deviation {{ $benford['mad'] }}, {{ $number($benford['n']) }} amounts).
                                    A poor fit is a pointer to look at rounded, invented or repeated amounts, not proof of a problem.
                                </p>
                                @foreach ($benford['digits'] as $digit => $figures)
                                    <div class="d-flex align-items-center small mb-1">
                                        <span class="mr-2" style="width: 1rem;">{{ $digit }}</span>
                                        <div class="progress flex-grow-1 position-relative" style="height: 10px;">
                                            <div class="progress-bar bg-success" style="width: {{ min(100, $figures['actual'] * 2) }}%"></div>
                                            <div class="position-absolute bg-dark" style="left: {{ min(100, $figures['expected'] * 2) }}%; width: 2px; height: 100%;" title="Expected {{ $figures['expected'] }}%"></div>
                                        </div>
                                        <span class="ml-2 text-nowrap" style="width: 7rem;">{{ $figures['actual'] }}% <span class="text-muted">(exp. {{ $figures['expected'] }}%)</span></span>
                                    </div>
                                @endforeach
                            @else
                                <p class="small text-muted mb-0">Too few amounts for this test (it needs at least 200).</p>
                            @endif
                        </div>
                    </section>
                </div>
            </div>

            <div class="small text-muted mb-3">
                How it works: unit costs and amounts are compared with similar rows using the median and the median absolute deviation, which a few
                extreme rows cannot distort; 3.5 or more on that scale is flagged. A finding is a reason to look again, not proof of an error.
            </div>

        {{-- ------------------------------------------------------------------ business units --}}
        @elseif ($tab === 'units')
            @include('livewire.analysis.partials.filters', ['showSeverity' => false])

            <section class="card shadow-sm" aria-label="Business units">
                <div class="table-responsive" style="max-height: 65vh;">
                    <table class="table table-head-fixed table-hover mb-0">
                        <thead>
                            <tr class="text-nowrap">
                                <th scope="col">Business unit</th>
                                <th scope="col">Directorate</th>
                                <th scope="col" class="text-right">Items</th>
                                <th scope="col" class="text-right">Budget (ZMW)</th>
                                <th scope="col" class="text-right">Share</th>
                                <th scope="col" class="text-right">Largest item</th>
                                <th scope="col" class="text-right" title="Robust z-score of the unit's total against all units">Score</th>
                                <th scope="col">Flags</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($units as $unit)
                                <tr wire:key="unit-{{ $unit['code'] }}">
                                    <td>{{ $unit['name'] ?: '—' }}<div class="small text-muted">{{ $unit['code'] }}</div></td>
                                    <td>{{ $unit['directorate'] ?: '—' }}</td>
                                    <td class="text-right">{{ $number($unit['items']) }}</td>
                                    <td class="text-right text-nowrap font-weight-bold" style="font-variant-numeric: tabular-nums;">{{ $money($unit['budget']) }}</td>
                                    <td class="text-right">{{ $unit['share'] }}%</td>
                                    <td class="text-right">{{ $unit['top_share'] }}%</td>
                                    <td class="text-right">{{ $unit['z'] ?? '—' }}</td>
                                    <td>
                                        @forelse ($unit['flags'] as $flag)
                                            <span class="badge badge-warning d-block text-wrap text-left mb-1">{{ $flag }}</span>
                                        @empty
                                            <span class="text-muted small">—</span>
                                        @endforelse
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center py-5 text-muted">No business units match these filters</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        {{-- ------------------------------------------------------------------ one check --}}
        @elseif ($items)
            @php [$checkLabel, $checkIcon, $checkAbout] = $checks[$tab]; $check = $analysis['checks'][$tab]; @endphp

            <p class="text-muted small mb-2">{{ $checkAbout }}</p>

            @include('livewire.analysis.partials.filters', ['showSeverity' => true])

            <section class="card shadow-sm" aria-label="{{ $checkLabel }}">
                <div class="table-responsive" style="max-height: 65vh;" tabindex="0" role="region" aria-label="Scrollable findings table">
                    <table class="table table-head-fixed table-hover mb-0">
                        <thead>
                            <tr class="text-nowrap">
                                <th scope="col">Severity</th>
                                <th scope="col">Item</th>
                                <th scope="col">Business unit</th>
                                <th scope="col" class="text-right">Quantity</th>
                                <th scope="col" class="text-right">Unit cost</th>
                                <th scope="col" class="text-right">Budget (ZMW)</th>
                                <th scope="col" class="text-wrap" style="min-width: 18rem;">Why it was flagged</th>
                                <th scope="col" class="text-right">Open</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $finding)
                                <tr wire:key="finding-{{ $tab }}-{{ $finding['id'] }}">
                                    <td class="align-middle"><span class="badge {{ $badge[$finding['severity']] }}">{{ ucfirst($finding['severity']) }}</span></td>
                                    <td>
                                        <span class="badge {{ $kindBadge[$finding['kind']] ?? 'badge-secondary' }} mr-1">{{ ucfirst($finding['kind']) }}</span>
                                        <span class="badge badge-light border">{{ $finding['code'] }}</span>
                                        <div class="small">{{ \Illuminate\Support\Str::limit($finding['description'], 80) }}</div>
                                        @if ($finding['by_name'] !== '' || $finding['by'] !== '')
                                            <div class="small text-muted"><i class="far fa-user mr-1" aria-hidden="true"></i>{{ $finding['by_name'] ?: $finding['by'] }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $finding['bu_name'] ?: '—' }}<div class="small text-muted">{{ $finding['bu'] }}</div></td>
                                    <td class="text-right text-nowrap">{{ $quantity($finding['qty']) }}</td>
                                    <td class="text-right text-nowrap" style="font-variant-numeric: tabular-nums;">{{ $money($finding['cost']) }}</td>
                                    <td class="text-right text-nowrap font-weight-bold" style="font-variant-numeric: tabular-nums;">{{ $money($finding['budget']) }}</td>
                                    <td class="text-break small">
                                        {{ $finding['reason'] }}
                                        <div class="text-muted">{{ $finding['reference'] }}</div>
                                    </td>
                                    <td class="text-right">
                                        @if (in_array($finding['kind'], ['article', 'account', 'project'], true))
                                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('submission.' . $finding['kind'] . '.edit', $finding['id']) }}" target="_blank" rel="noopener"
                                               aria-label="Open {{ $finding['kind'] }} {{ $finding['code'] }}"><i class="fas fa-pen" aria-hidden="true"></i></a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5">
                                        <i class="fas fa-check-circle text-success mb-3" aria-hidden="true"></i>
                                        <div class="font-weight-bold">{{ $hasFilters ? 'No findings match these filters' : 'Nothing found by this check' }}</div>
                                        @if ($hasFilters)
                                            <button type="button" class="btn btn-sm btn-outline-secondary mt-2" wire:click="clearFilters">Clear filters</button>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="card-footer bg-white d-flex flex-wrap align-items-center justify-content-between">
                    <div class="small text-muted mr-3" role="status">
                        @if ($items->count())
                            Showing {{ $number($items->firstItem()) }}–{{ $number($items->lastItem()) }} of {{ $number($items->total()) }}
                        @else
                            0 findings
                        @endif
                        @if ($check['truncated'])
                            &middot; the {{ $number(count($check['items'])) }} most serious of {{ $number($check['count']) }} are listed
                        @endif
                    </div>
                    @if ($items->hasPages())
                        <div class="mt-2 mt-sm-0">{{ $items->links() }}</div>
                    @endif
                </div>
            </section>
        @endif
    </div>
    @endif
</div>

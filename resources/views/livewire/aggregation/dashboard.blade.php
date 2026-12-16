@php
    $money = fn ($value) => number_format((float) $value, 2);
    $number = fn ($value) => number_format((int) $value);
    $kindLabels = ['article' => 'Articles', 'account' => 'Accounts', 'project' => 'Projects'];
    $kindIcons = ['article' => 'fa-box', 'account' => 'fa-file-invoice-dollar', 'project' => 'fa-project-diagram'];
    $when = $summary['last'] ? $summary['last']->diffForHumans() : null;

    $cards = [
        ['Items planned', $number($summary['items']), 'fa-list-ul'],
        ['Total budget', 'ZMW ' . $money($summary['budget']), 'fa-coins'],
    ];

    if ($family === 'directorate') {
        $cards[] = ['Directorates', $number($summary['directorates']), 'fa-sitemap'];
    } else {
        $cards[] = ['Business units', $number($summary['units']) . ' (' . $number($summary['costUnits']) . ' cost units)', 'fa-building'];
    }

    $cards[] = ['Articles planned', $number($summary['articles']), 'fa-box'];

    /** Where a breakdown row leads. */
    $rowUrl = function (string $by, array $row) use ($aggregation, $family) {
        if ($row['key'] === '') {
            return null;
        }

        return match (true) {
            $by === 'group' => $aggregation->link('group.codeGroup.sub-group.index', [$row['key']]),
            $by === 'directorate' && $family === 'directorate' => $aggregation->link('group.index', [], ['directorate' => $row['key']]),
            $by === 'unit' && $family === 'bucc' => $aggregation->link('group.index', [], ['bu' => $row['key']]),
            default => null,
        };
    };
@endphp

<div>
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
        <div class="mr-3 mb-2">
            <h2 class="h4 font-weight-bold mb-1">{{ $heading }}</h2>
            <div class="text-muted">
                Overview of {{ $planLabel }}{{ $scopeDirectorate !== '' ? ' · ' . $scopeDirectorate : '' }}
                @if ($when)
                    &middot; last item submitted <span title="{{ $summary['last']->format('d M Y H:i') }}">{{ $when }}</span>
                @endif
            </div>
        </div>
        <div wire:loading class="text-muted mb-2"><i class="fas fa-sync-alt fa-spin mr-1" aria-hidden="true"></i>Updating…</div>
    </div>

    @include('livewire.aggregation.partials.plan-bar')

    @if ($summary['items'] === 0)
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <i class="fas fa-inbox fa-2x text-muted mb-3" aria-hidden="true"></i>
                <p class="h5 font-weight-bold mb-1">Nothing has been planned for {{ $planLabel }}</p>
                <p class="text-muted mb-0">Pick another plan above, or choose "All plans".</p>
            </div>
        </div>
    @else
        <div class="row">
            @foreach ($cards as [$label, $value, $icon])
                <div class="col-sm-6 col-xl-3">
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

        {{-- Where the budget comes from: articles, accounts and projects --}}
        <div class="row">
            @foreach ($summary['kinds'] as $kind => $figures)
                @php
                    $kindShare = $summary['budget'] > 0 ? round($figures['budget'] / $summary['budget'] * 100, 1) : 0;
                    $sectionUrl = $aggregation->sectionUrl($kind);
                @endphp
                <div class="col-md-{{ count($summary['kinds']) === 3 ? '4' : '6' }}">
                    <div class="card shadow-sm mb-3">
                        <div class="card-body py-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="font-weight-bold"><i class="fas fa-fw {{ $kindIcons[$kind] ?? 'fa-list' }} text-success mr-1" aria-hidden="true"></i>{{ $kindLabels[$kind] ?? ucfirst($kind) }}</span>
                                <a href="{{ $sectionUrl }}" class="small">View</a>
                            </div>
                            <div class="h5 font-weight-bold mb-0" style="font-variant-numeric: tabular-nums;">ZMW {{ $money($figures['budget']) }}</div>
                            <div class="small text-muted mb-2">{{ $number($figures['items']) }} items &middot; {{ $kindShare }}% of the budget</div>
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: {{ $kindShare }}%"
                                     aria-valuenow="{{ $kindShare }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($family === 'directorate' && $summary['noDirectorate'] > 0)
            <div class="alert alert-warning" role="status">
                {{ $number($summary['noDirectorate']) }} item(s) have no directorate, because their business unit is not on the organogram.
            </div>
        @endif

        {{-- Breakdowns --}}
        <div class="row">
            @foreach ($breakdowns as $by => $breakdown)
                @php $data = $breakdown['data']; @endphp
                <div class="col-lg-{{ count($breakdowns) === 3 ? '4' : '6' }}">
                    <section class="card shadow-sm mb-3" aria-label="{{ $breakdown['title'] }}">
                        <div class="card-header bg-light font-weight-bold">{{ $breakdown['title'] }}</div>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr class="text-nowrap">
                                        <th scope="col">{{ ucfirst(rtrim($breakdown['noun'], 's')) }}</th>
                                        <th scope="col" class="text-right">Items</th>
                                        <th scope="col" class="text-right">Budget (ZMW)</th>
                                        <th scope="col" style="min-width: 110px;">Share</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($data['rows'] as $row)
                                        @php $url = $rowUrl($by, $row); @endphp
                                        <tr>
                                            <td>
                                                @if ($by !== 'directorate' && $row['key'] !== '')
                                                    <span class="badge badge-light border mr-1">{{ $row['key'] }}</span>
                                                @endif
                                                @if ($url)
                                                    <a href="{{ $url }}">{{ $row['label'] }}</a>
                                                @else
                                                    {{ $row['label'] }}
                                                @endif
                                            </td>
                                            <td class="text-right text-nowrap" style="font-variant-numeric: tabular-nums;">{{ $number($row['items']) }}</td>
                                            <td class="text-right text-nowrap" style="font-variant-numeric: tabular-nums;">{{ $money($row['budget']) }}</td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="progress flex-grow-1 mr-2" style="height: 6px;">
                                                        <div class="progress-bar bg-success" role="progressbar" style="width: {{ $row['share'] }}%"
                                                             aria-valuenow="{{ $row['share'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                                                    </div>
                                                    <span class="small text-muted text-nowrap">{{ $row['share'] }}%</span>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center text-muted py-4">Nothing to show</td></tr>
                                    @endforelse

                                    @if ($data['other'])
                                        <tr class="text-muted">
                                            <td>Other ({{ $number($data['other']['count']) }} {{ $breakdown['noun'] }})</td>
                                            <td class="text-right" style="font-variant-numeric: tabular-nums;">{{ $number($data['other']['items']) }}</td>
                                            <td class="text-right text-nowrap" style="font-variant-numeric: tabular-nums;">{{ $money($data['other']['budget']) }}</td>
                                            <td><span class="small">{{ $data['other']['share'] }}%</span></td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
            @endforeach
        </div>

        <div class="small text-muted mb-3">
            Pages above are limited to {{ $planLabel }}; use the tabs to see the detail and download it to Excel.
        </div>
    @endif
</div>

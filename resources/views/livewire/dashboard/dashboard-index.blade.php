@php
    $money = fn ($value) => number_format((float) $value, 2);
    $kindLabels = ['article' => 'Articles', 'account' => 'Accounts', 'project' => 'Projects'];
    $kindBadges = ['article' => 'success', 'account' => 'info', 'project' => 'warning', 'other' => 'secondary'];
    $user = Auth::user();
    $budgetYear = session('current_budget');
    $planVersion = session('version');
    $coverage = $unitTotal ? min(100, round($summary['units'] / $unitTotal * 100)) : null;
    $tabs = [
        'people' => ['People', $summary['people'], 'fa-user-friends'],
        'units' => ['Business units', $summary['units'], 'fa-building'],
        'missing' => ['Not submitted yet', $organogram ? $missingCount : null, 'fa-hourglass-half'],
        'recent' => ['Recent activity', null, 'fa-history'],
    ];
    $when = fn ($date) => $date ? $date->diffForHumans() : '—';
    $whenTitle = fn ($date) => $date ? $date->format('d M Y H:i') : '';
@endphp

<div>
    {{-- Header --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
        <div class="mr-3 mb-2">
            <h2 class="h4 font-weight-bold mb-1">Dashboard</h2>
            <div class="text-muted">
                Welcome{{ $user?->name ? ', ' . $user->name : '' }}.
                @if ($budgetYear)
                    Working on the {{ $budgetYear }} plan{{ $planVersion ? ', version ' . $planVersion : '' }}.
                @endif
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center">
            <div class="form-inline mr-2 mb-2">
                <label class="mr-2 text-muted" for="dashboard-year">Budget year</label>
                <select id="dashboard-year" class="form-control" wire:model.live="year">
                    <option value="">All years</option>
                    @foreach ($years as $y)
                        <option value="{{ $y }}">{{ $y }}{{ (string)$y === $selectedYear ? ' (selected)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <x-submission-import-menu kind="article" />
            <a class="btn btn-success mb-2" href="{{ route('submission.article.create') }}">
                <i class="fas fa-plus mr-1" aria-hidden="true"></i> Add item
            </a>
        </div>
    </div>

    @if ($summary['items'] === 0)
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <i class="fas fa-file-upload fa-2x text-muted mb-3" aria-hidden="true"></i>
                <p class="h5 font-weight-bold mb-1">
                    {{ $year !== '' ? 'Nothing has been submitted for ' . $year : 'Nothing has been submitted yet' }}
                </p>
                <p class="text-muted">Upload a filled Excel template or add items one at a time.</p>
                @if ($year !== '')
                    <a class="btn btn-success mr-1" href="{{ route('submission.article.upload.show') }}">Upload from Excel</a>
                    <button type="button" class="btn btn-outline-secondary" wire:click="showAllYears">Show all years</button>
                @else
                    <a class="btn btn-success" href="{{ route('submission.article.upload.show') }}">Upload from Excel</a>
                @endif
            </div>
        </div>
    @else
        {{-- Key figures --}}
        <div class="row">
            @foreach ([
                ['Items submitted', number_format($summary['items']), 'fa-list-ul', null],
                ['Total budget', 'ZMW ' . $money($summary['budget']), 'fa-coins', null],
                ['People who submitted', number_format($summary['people']), 'fa-user-friends', null],
                ['Business units', number_format($summary['units']) . ($unitTotal ? ' of ' . number_format($unitTotal) : ''), 'fa-building', $coverage],
            ] as [$label, $value, $icon, $progress])
                <div class="col-sm-6 col-xl-3">
                    <div class="card card-outline card-success shadow-sm mb-3">
                        <div class="card-body py-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="text-break">
                                    <div class="text-muted">{{ $label }}</div>
                                    <div class="h4 font-weight-bold mb-0" style="font-variant-numeric: tabular-nums;">{{ $value }}</div>
                                </div>
                                <span class="rounded-circle bg-light text-success p-3 ml-3" aria-hidden="true">
                                    <i class="fas fa-fw {{ $icon }}"></i>
                                </span>
                            </div>
                            @if ($progress !== null)
                                <div class="progress mt-2" style="height: 6px;" role="progressbar"
                                     aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100"
                                     aria-label="Business units that have submitted">
                                    <div class="progress-bar bg-success" style="width: {{ $progress }}%"></div>
                                </div>
                                <div class="small text-muted mt-1">{{ $progress }}% have submitted</div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- By kind --}}
        <div class="row">
            @foreach ($kinds as $kind)
                @php
                    $kindItems = $summary['kinds'][$kind]['items'] ?? 0;
                    $share = $summary['items'] > 0 ? round($kindItems / $summary['items'] * 100) : 0;
                @endphp
                <div class="col-md-{{ count($kinds) === 3 ? 4 : 6 }}">
                    <a href="{{ route('submission.' . $kind . '.index') }}" class="text-reset text-decoration-none">
                        <div class="card shadow-sm mb-3">
                            <div class="card-body py-3">
                                <div class="d-flex justify-content-between align-items-baseline">
                                    <span class="font-weight-bold">
                                        <span class="badge badge-{{ $kindBadges[$kind] }}">{{ $kindLabels[$kind] }}</span>
                                    </span>
                                    <span class="text-muted small">{{ number_format($kindItems) }} items &middot; {{ $share }}%</span>
                                </div>
                                <div class="h5 font-weight-bold mt-2 mb-2" style="font-variant-numeric: tabular-nums;">
                                    ZMW {{ $money($summary['kinds'][$kind]['budget'] ?? 0) }}
                                </div>
                                <div class="progress" style="height: 6px;" role="progressbar" aria-valuenow="{{ $share }}"
                                     aria-valuemin="0" aria-valuemax="100" aria-label="Share of items">
                                    <div class="progress-bar bg-{{ $kindBadges[$kind] }}" style="width: {{ $share }}%"></div>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        <div class="small text-muted mb-3">
            @if ($summary['last'])
                Last submission {{ $when($summary['last']) }} ({{ $whenTitle($summary['last']) }}).
            @endif
            Figures cover {{ $year !== '' ? 'the ' . $year . ' budget year' : 'all budget years' }}.
            People are counted from who saved or uploaded each item; items loaded by the system have no person recorded.
        </div>

        {{-- Insights --}}
        @if ($insights)
            @php
                $trend = $insights['trend'];
                $directorates = $insights['directorates'];
                $funding = $insights['funding'];
                $tenders = $insights['tenders'];
                $health = $insights['health'];
                $largest = $insights['largest'];
                $share = fn ($value, $total) => $total > 0 ? round($value / $total * 100, 1) : 0;
            @endphp

            <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                <h3 class="h5 font-weight-bold mb-0">Insights</h3>
                <div class="small text-muted">
                    Updated {{ $insights['built_at']->format('H:i') }}
                    <button type="button" class="btn btn-link btn-sm py-0" wire:click="refreshInsights" wire:loading.attr="disabled" wire:target="refreshInsights">
                        <i class="fas fa-sync-alt mr-1" wire:loading.class="fa-spin" wire:target="refreshInsights" aria-hidden="true"></i>Refresh
                    </button>
                </div>
            </div>

            <div class="row">
                {{-- Pace --}}
                <div class="col-lg-8">
                    <div class="card shadow-sm mb-3 h-100">
                        <div class="card-header bg-white">
                            <h4 class="card-title h6 font-weight-bold mb-0">Submissions in the last {{ count($trend['days']) }} days</h4>
                            <span class="float-right text-muted small">{{ number_format($trend['items']) }} items</span>
                        </div>
                        <div class="card-body">
                            @if ($trend['items'] === 0)
                                <div class="text-center text-muted py-4">
                                    <i class="far fa-calendar fa-2x mb-2" aria-hidden="true"></i>
                                    <div>Nothing was saved in the last {{ count($trend['days']) }} days.</div>
                                </div>
                            @else
                                <div class="d-flex align-items-end" style="height: 130px;" role="img"
                                     aria-label="Items saved per day over the last {{ count($trend['days']) }} days">
                                    @foreach ($trend['days'] as $day)
                                        <div class="flex-fill d-flex flex-column justify-content-end align-items-center px-1" style="height: 100%;"
                                             title="{{ $day['date']->format('D d M') }}: {{ number_format($day['items']) }} items, ZMW {{ $money($day['budget']) }}">
                                            <small class="text-muted" style="font-size: 10px;">{{ $day['items'] > 0 ? number_format($day['items']) : '' }}</small>
                                            <div class="w-100 rounded-top {{ $day['items'] > 0 ? 'bg-success' : 'bg-light' }}"
                                                 style="height: {{ $day['items'] > 0 ? max(4, round($day['items'] / $trend['max'] * 100)) : 2 }}%; min-height: 2px;"></div>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="d-flex border-top pt-1">
                                    @foreach ($trend['days'] as $day)
                                        <div class="flex-fill text-center text-muted px-0" style="font-size: 10px;">
                                            {{ $day['date']->format('j') }}<br>{{ $loop->first || $day['date']->day === 1 ? $day['date']->format('M') : '' }}
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Data completeness --}}
                <div class="col-lg-4">
                    <div class="card shadow-sm mb-3 h-100">
                        <div class="card-header bg-white">
                            <h4 class="card-title h6 font-weight-bold mb-0">Data completeness</h4>
                        </div>
                        <div class="card-body">
                            @forelse ($health['checks'] as $check)
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between small">
                                        <span>{{ $check['label'] }}</span>
                                        <span class="text-muted">{{ number_format($check['count']) }} &middot; {{ $check['percent'] }}%</span>
                                    </div>
                                    <div class="progress" style="height: 5px;" role="progressbar" aria-valuenow="{{ $check['percent'] }}"
                                         aria-valuemin="0" aria-valuemax="100" aria-label="{{ $check['label'] }}">
                                        <div class="progress-bar bg-{{ $loop->last ? 'secondary' : ($check['percent'] === 0 ? 'success' : ($check['percent'] < 20 ? 'warning' : 'danger')) }}"
                                             style="width: {{ max($check['percent'], $check['count'] > 0 ? 2 : 0) }}%"></div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-muted small">These checks could not be loaded right now.</div>
                            @endforelse
                            <div class="small text-muted mt-3">Out of {{ number_format($health['total']) }} items. Fixing the red ones makes the plan easier to schedule.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                {{-- Directorates --}}
                <div class="col-lg-6">
                    <div class="card shadow-sm mb-3 h-100">
                        <div class="card-header bg-white">
                            <h4 class="card-title h6 font-weight-bold mb-0">Budget by directorate</h4>
                            <span class="float-right text-muted small">ZMW {{ $money($directorates['total']) }}</span>
                        </div>
                        <div class="card-body">
                            @forelse ($directorates['rows'] as $row)
                                @php $pct = $share($row['budget'], $directorates['total']); @endphp
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between small">
                                        <span class="text-break mr-2">{{ $row['label'] }}</span>
                                        <span class="text-nowrap text-muted">ZMW {{ $money($row['budget']) }} &middot; {{ $pct }}%</span>
                                    </div>
                                    <div class="progress" style="height: 6px;" role="progressbar" aria-valuenow="{{ $pct }}"
                                         aria-valuemin="0" aria-valuemax="100" aria-label="{{ $row['label'] }} share of budget">
                                        <div class="progress-bar bg-success" style="width: {{ max($pct, 1) }}%"></div>
                                    </div>
                                    <div class="small text-muted">{{ number_format($row['items']) }} items</div>
                                </div>
                            @empty
                                <div class="text-muted small">No directorate figures to show.</div>
                            @endforelse
                            @if ($directorates['other'])
                                <div class="small text-muted border-top pt-2">
                                    + {{ number_format($directorates['other']['count']) }} more
                                    ({{ number_format($directorates['other']['items']) }} items, ZMW {{ $money($directorates['other']['budget']) }})
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Funding sources --}}
                <div class="col-lg-6">
                    <div class="card shadow-sm mb-3 h-100">
                        <div class="card-header bg-white">
                            <h4 class="card-title h6 font-weight-bold mb-0">Budget by funding source</h4>
                            <span class="float-right text-muted small">ZMW {{ $money($funding['total']) }}</span>
                        </div>
                        <div class="card-body">
                            @forelse ($funding['rows'] as $row)
                                @php $pct = $share($row['budget'], $funding['total']); @endphp
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between small">
                                        <span class="text-break mr-2">{{ $row['label'] }}</span>
                                        <span class="text-nowrap text-muted">ZMW {{ $money($row['budget']) }} &middot; {{ $pct }}%</span>
                                    </div>
                                    <div class="progress" style="height: 6px;" role="progressbar" aria-valuenow="{{ $pct }}"
                                         aria-valuemin="0" aria-valuemax="100" aria-label="{{ $row['label'] }} share of budget">
                                        <div class="progress-bar bg-info" style="width: {{ max($pct, 1) }}%"></div>
                                    </div>
                                    <div class="small text-muted">{{ number_format($row['items']) }} items</div>
                                </div>
                            @empty
                                <div class="text-muted small">No funding source figures to show.</div>
                            @endforelse
                            @if ($funding['other'])
                                <div class="small text-muted border-top pt-2">
                                    + {{ number_format($funding['other']['count']) }} more
                                    ({{ number_format($funding['other']['items']) }} items, ZMW {{ $money($funding['other']['budget']) }})
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                {{-- Tender timeline --}}
                <div class="col-lg-7">
                    <div class="card shadow-sm mb-3 h-100">
                        <div class="card-header bg-white">
                            <h4 class="card-title h6 font-weight-bold mb-0">When tenders are planned</h4>
                            <span class="float-right text-muted small">{{ number_format($tenders['dated']) }} items with a date</span>
                        </div>
                        <div class="card-body">
                            @if (count($tenders['months']) === 0)
                                <div class="text-center text-muted py-4">
                                    <i class="far fa-calendar-alt fa-2x mb-2" aria-hidden="true"></i>
                                    <div>No tender advertising dates have been entered yet.</div>
                                </div>
                            @else
                                <div class="d-flex align-items-end" style="height: 130px;" role="img" aria-label="Items planned for tender advertising per month">
                                    @foreach ($tenders['months'] as $month)
                                        <div class="flex-fill d-flex flex-column justify-content-end align-items-center px-1" style="height: 100%; min-width: 0;"
                                             title="{{ $month['label'] }}: {{ number_format($month['items']) }} items, ZMW {{ $money($month['budget']) }}">
                                            <small class="text-muted" style="font-size: 10px;">{{ number_format($month['items']) }}</small>
                                            <div class="w-100 bg-primary rounded-top"
                                                 style="height: {{ max(4, round($month['items'] / $tenders['max'] * 100)) }}%;"></div>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="d-flex border-top pt-1">
                                    @foreach ($tenders['months'] as $month)
                                        <div class="flex-fill text-center text-muted px-0" style="font-size: 10px; min-width: 0;">
                                            {{ \Illuminate\Support\Str::before($month['label'], ' ') }}<br>{{ \Illuminate\Support\Str::after($month['label'], ' ') }}
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Largest items --}}
                <div class="col-lg-5">
                    <div class="card shadow-sm mb-3 h-100">
                        <div class="card-header bg-white">
                            <h4 class="card-title h6 font-weight-bold mb-0">Largest items</h4>
                        </div>
                        <ul class="list-group list-group-flush">
                            @forelse ($largest as $item)
                                <li class="list-group-item d-flex justify-content-between align-items-start">
                                    <div class="mr-2" style="min-width: 0;">
                                        <span class="badge badge-{{ $kindBadges[$item['kind']] ?? 'secondary' }}">{{ ucfirst($item['kind']) }}</span>
                                        @if ($item['code'])<span class="badge badge-light border">{{ $item['code'] }}</span>@endif
                                        <div class="small text-break mt-1">{{ \Illuminate\Support\Str::limit($item['description'] ?? '—', 80) }}</div>
                                        @if ($item['unit'])<div class="small text-muted">{{ $item['unit'] }}</div>@endif
                                    </div>
                                    <div class="text-nowrap font-weight-bold small" style="font-variant-numeric: tabular-nums;">{{ $money($item['budget']) }}</div>
                                </li>
                            @empty
                                <li class="list-group-item text-muted small">No items to show.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        {{-- Who submitted --}}
        <section class="card shadow-sm" aria-label="Who has submitted">
            <div class="card-header bg-light pt-3 pb-2">
                <ul class="nav nav-pills mb-2" role="tablist">
                    @foreach ($tabs as $key => [$label, $count, $icon])
                        <li class="nav-item mr-1 mb-1">
                            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                                    class="nav-link py-1 px-3 {{ $tab === $key ? 'active bg-success' : 'text-secondary bg-transparent border-0' }}"
                                    wire:click="show('{{ $key }}')">
                                <i class="fas {{ $icon }} mr-1" aria-hidden="true"></i>{{ $label }}
                                @if ($count !== null)
                                    <span class="badge {{ $tab === $key ? 'badge-light' : 'badge-secondary' }} ml-1">{{ number_format($count) }}</span>
                                @endif
                            </button>
                        </li>
                    @endforeach
                </ul>

                @if ($tab !== 'recent')
                    <div class="row align-items-end">
                        <div class="col-sm-8 col-lg-5 mb-2">
                            <label class="mb-1" for="dashboard-search">
                                {{ $tab === 'people' ? 'Search by name, staff number, business unit or directorate' : 'Search by business unit code or name' }}
                            </label>
                            <input id="dashboard-search" type="search" class="form-control" wire:model.live.debounce.400ms="search">
                        </div>
                        <div class="col-sm-4 mb-2">
                            <button type="button" class="btn btn-outline-secondary" wire:click="clearFilters" @disabled(!$hasFilters)>Clear filters</button>
                        </div>
                    </div>
                @endif
            </div>

            <div wire:loading.class="opacity-50">
                @if ($tab === 'recent')
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr class="text-nowrap">
                                    <th scope="col">When</th>
                                    <th scope="col">Who</th>
                                    <th scope="col">Item</th>
                                    <th scope="col">Business unit</th>
                                    <th scope="col" class="text-right">Budget (ZMW)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recent as $row)
                                    <tr wire:key="recent-{{ $row['id'] }}">
                                        <td class="text-nowrap" title="{{ $whenTitle($row['at']) }}">{{ $when($row['at']) }}</td>
                                        <td>
                                            {{ $row['by'] ?? 'Not recorded' }}
                                            @if ($row['by_man_no'])<div class="small text-muted">{{ $row['by_man_no'] }}</div>@endif
                                        </td>
                                        <td>
                                            <span class="badge badge-{{ $kindBadges[$row['kind']] }}">{{ ucfirst($row['kind']) }}</span>
                                            <span class="badge badge-light border">{{ $row['code'] ?? '—' }}</span>
                                            @if ($row['description'])<div class="small mt-1 text-break">{{ \Illuminate\Support\Str::limit($row['description'], 110) }}</div>@endif
                                        </td>
                                        <td>
                                            {{ $row['unit_name'] ?? '—' }}
                                            @if ($row['unit_code'])<div class="small text-muted">{{ $row['unit_code'] }}</div>@endif
                                        </td>
                                        <td class="text-right text-nowrap" style="font-variant-numeric: tabular-nums;">{{ $money($row['budget']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted py-4">No submissions to show.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @elseif ($tab === 'missing')
                    @if (!$organogram)
                        <div class="p-4 text-center text-muted">
                            <i class="fas fa-plug mb-2" aria-hidden="true"></i>
                            <p class="mb-0">The list of business units could not be loaded right now, because it comes from a separate system.
                                Try again in a few minutes.</p>
                        </div>
                    @else
                        <div class="table-responsive" style="max-height: 60vh;">
                            <table class="table table-head-fixed table-hover mb-0">
                                <thead>
                                    <tr><th scope="col">Business unit code</th><th scope="col">Business unit</th></tr>
                                </thead>
                                <tbody>
                                    @forelse ($table as $row)
                                        <tr wire:key="missing-{{ $row['code'] }}">
                                            <td><span class="badge badge-light border">{{ $row['code'] }}</span></td>
                                            <td>{{ $row['name'] ?? '—' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2" class="text-center py-4">
                                                <span class="font-weight-bold">{{ $hasFilters ? 'No business unit matches' : 'Every business unit has submitted' }}</span>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif
                @else
                    @php
                        $isPeople = $tab === 'people';
                        $sortHead = fn ($key, $label, $class = '') => [$key, $label, $class];
                    @endphp
                    <div class="table-responsive" style="max-height: 60vh;" tabindex="0" role="region" aria-label="Scrollable table">
                        <table class="table table-head-fixed table-hover mb-0">
                            <thead>
                                <tr class="text-nowrap">
                                    <th scope="col" aria-sort="{{ $sort === 'name' ? 'ascending' : 'none' }}">
                                        <button type="button" class="btn btn-link p-0 font-weight-bold text-reset" wire:click="sortBy('name')">
                                            {{ $isPeople ? 'Person' : 'Business unit' }} @if ($sort === 'name')<i class="fas fa-sort-alpha-down" aria-hidden="true"></i>@endif
                                        </button>
                                    </th>
                                    @if ($isPeople)
                                        <th scope="col">Their business unit</th>
                                    @else
                                        <th scope="col" class="text-right">People</th>
                                    @endif
                                    @foreach ($kinds as $kind)
                                        <th scope="col" class="text-right">{{ $kindLabels[$kind] }}</th>
                                    @endforeach
                                    <th scope="col" class="text-right" aria-sort="{{ $sort === 'items' ? 'descending' : 'none' }}">
                                        <button type="button" class="btn btn-link p-0 font-weight-bold text-reset" wire:click="sortBy('items')">
                                            Items @if ($sort === 'items')<i class="fas fa-sort-amount-down" aria-hidden="true"></i>@endif
                                        </button>
                                    </th>
                                    <th scope="col" class="text-right" aria-sort="{{ $sort === 'budget' ? 'descending' : 'none' }}">
                                        <button type="button" class="btn btn-link p-0 font-weight-bold text-reset" wire:click="sortBy('budget')">
                                            Budget (ZMW) @if ($sort === 'budget')<i class="fas fa-sort-amount-down" aria-hidden="true"></i>@endif
                                        </button>
                                    </th>
                                    <th scope="col" class="text-right" aria-sort="{{ $sort === 'last' ? 'descending' : 'none' }}">
                                        <button type="button" class="btn btn-link p-0 font-weight-bold text-reset" wire:click="sortBy('last')">
                                            Last submitted @if ($sort === 'last')<i class="fas fa-sort-amount-down" aria-hidden="true"></i>@endif
                                        </button>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($table as $row)
                                    <tr wire:key="{{ $tab }}-{{ $isPeople ? ($row['man_no'] ?? 'x') . '-' . $row['name'] : $row['code'] }}">
                                        <th scope="row" class="font-weight-normal">
                                            @if ($isPeople)
                                                @if ($row['man_no'])
                                                    <a href="{{ route('profile.show', $row['man_no']) }}" class="{{ $row['recorded'] ? 'font-weight-bold' : 'text-muted font-italic' }}">{{ $row['name'] }}</a>
                                                @else
                                                    <span class="{{ $row['recorded'] ? 'font-weight-bold' : 'text-muted font-italic' }}">{{ $row['name'] }}</span>
                                                @endif
                                                <div class="small text-muted">
                                                    {{ $row['man_no'] ? 'Staff no. ' . $row['man_no'] : '' }}
                                                    @if ($row['directorate']) &middot; {{ $row['directorate'] }} @endif
                                                </div>
                                            @else
                                                <span class="badge badge-light border">{{ $row['code'] }}</span>
                                                <div>{{ $row['name'] ?? '—' }}</div>
                                            @endif
                                        </th>
                                        <td class="{{ $isPeople ? '' : 'text-right' }}">
                                            @if ($isPeople)
                                                {{ $row['unit_name'] ?? '—' }}
                                                @if ($row['unit_code'])<div class="small text-muted">{{ $row['unit_code'] }}</div>@endif
                                            @else
                                                {{ number_format($row['people']) }}
                                            @endif
                                        </td>
                                        @foreach ($kinds as $kind)
                                            <td class="text-right" style="font-variant-numeric: tabular-nums;">
                                                {{ ($row['kinds'][$kind] ?? 0) > 0 ? number_format($row['kinds'][$kind]) : '—' }}
                                            </td>
                                        @endforeach
                                        <td class="text-right font-weight-bold" style="font-variant-numeric: tabular-nums;">{{ number_format($row['items']) }}</td>
                                        <td class="text-right text-nowrap" style="font-variant-numeric: tabular-nums;">{{ $money($row['budget']) }}</td>
                                        <td class="text-right text-nowrap" title="{{ $whenTitle($row['last']) }}">{{ $when($row['last']) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ 5 + count($kinds) }}" class="text-center py-4">
                                            <span class="font-weight-bold">No {{ $isPeople ? 'people' : 'business units' }} match these filters</span>
                                            @if ($hasFilters)
                                                <div><button type="button" class="btn btn-link btn-sm" wire:click="clearFilters">Clear filters</button></div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            @if ($table && $table->total() > 0)
                <div class="card-footer bg-white d-flex flex-wrap align-items-center justify-content-between">
                    <div class="small text-muted mr-3" role="status">
                        Showing {{ number_format($table->firstItem()) }}–{{ number_format($table->lastItem()) }} of {{ number_format($table->total()) }}
                    </div>
                    @if ($table->hasPages())
                        <div class="mt-2 mt-sm-0">{{ $table->links() }}</div>
                    @endif
                </div>
            @endif
        </section>
    @endif
</div>

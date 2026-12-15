<div class="container-fluid" x-data="{ tab: 'recent' }">
    @php
        $dash = '<span class="text-muted">&mdash;</span>';
        $val = function ($value) use ($dash) {
            $value = trim((string)$value);
            return new \Illuminate\Support\HtmlString($value === '' ? $dash : e($value));
        };
        $day = function ($value) use ($dash) {
            if (blank($value)) {
                return new \Illuminate\Support\HtmlString($dash);
            }
            try {
                return new \Illuminate\Support\HtmlString(e(\Carbon\Carbon::parse($value)->format('d M Y')));
            } catch (\Throwable $e) {
                return new \Illuminate\Support\HtmlString(e((string)$value));
            }
        };
        $kindLabels = ['article' => 'Article', 'account' => 'Account', 'project' => 'Project', 'other' => 'Other'];
        $kindIcons = ['article' => 'fa-box', 'account' => 'fa-file-invoice-dollar', 'project' => 'fa-project-diagram'];
        $kindColors = ['article' => 'success', 'account' => 'info', 'project' => 'warning'];
        $hasItems = $hasManNo && $activity && $activity['items'] > 0;
        $unitLine = collect([trim((string)$user->bu_name), trim((string)$user->directorate)])->filter()->unique()->implode(' · ');
    @endphp

    <style>
        .pf-banner { height: 96px; background: linear-gradient(120deg, #14532d 0%, #1e8449 55%, #52b788 100%); }
        .pf-avatar { width: 96px; height: 96px; margin-top: -48px; font-size: 2.2rem; font-weight: 600; border: 4px solid #fff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .15); flex: 0 0 auto; }
        .pf-chip { display: inline-flex; align-items: center; background: #f1f5f3; color: #355; border-radius: 999px;
            padding: .15rem .7rem; font-size: .82rem; margin: 0 .35rem .35rem 0; }
        .pf-chip i { margin-right: .4rem; opacity: .7; }
        .pf-stats { display: grid; grid-template-columns: repeat(4, 1fr); border-top: 1px solid #eef1ef; }
        .pf-stat { padding: .9rem 1.1rem; border-right: 1px solid #eef1ef; min-width: 0; }
        .pf-stat:last-child { border-right: 0; }
        .pf-stat .num { font-size: 1.45rem; font-weight: 600; line-height: 1.2; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .pf-stat .lbl { font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; color: #7b8a83; }
        @media (max-width: 767.98px) {
            .pf-stats { grid-template-columns: repeat(2, 1fr); }
            .pf-stat:nth-child(2) { border-right: 0; }
            .pf-stat:nth-child(-n+2) { border-bottom: 1px solid #eef1ef; }
        }
        .pf-h { font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #7b8a83; margin: 1.1rem 0 .5rem; }
        .pf-h:first-child { margin-top: 0; }
        .pf-dl { display: grid; grid-template-columns: 7.5rem 1fr; gap: .35rem .75rem; margin: 0; font-size: .9rem; }
        .pf-dl dt { font-weight: 400; color: #7b8a83; }
        .pf-dl dd { margin: 0; word-break: break-word; }
        .pf-tabs .nav-link { cursor: pointer; font-weight: 600; }
        .pf-bar { height: 8px; border-radius: 4px; background: #eef1ef; overflow: hidden; }
        .pf-bar > span { display: block; height: 100%; }
    </style>

    {{-- ====================================================== Find people --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
        <div class="text-muted small mb-1">
            @if ($isOwner) My profile @else Viewing a colleague&rsquo;s profile @endif
            @unless ($isOwner)
                &middot; <a href="{{ route('profile') }}">back to my profile</a>
            @endunless
        </div>
        <div class="mb-1 w-100 w-md-auto" style="max-width:420px; flex: 1 1 280px">
            <livewire:profile.profile-search />
        </div>
    </div>

    {{-- ============================================================ Hero --}}
    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="pf-banner"></div>
        <div class="card-body pt-0 pb-3">
            <div class="d-flex flex-wrap align-items-end">
                <span class="pf-avatar d-inline-flex align-items-center justify-content-center rounded-circle bg-success text-white mr-3">{{ $initials }}</span>

                <div class="flex-grow-1 pt-2" style="min-width:240px">
                    <h3 class="mb-0 font-weight-bold">{{ $user->name ?: $user->username }}</h3>
                    <div class="text-muted">{{ $user->job_title ?: 'No job title on record' }}@if ($unitLine !== '') <span class="mx-1">&middot;</span> {{ $unitLine }}@endif</div>
                </div>

                <div class="pt-2 text-md-right">
                    <span class="badge badge-{{ $status['class'] }} px-2 py-1">{{ $status['label'] }}</span>
                    @if ($status['note'])<small class="text-muted">{{ $status['note'] }}</small>@endif
                    @foreach ($roles as $role)
                        <span class="badge badge-info px-2 py-1">{{ $role }}</span>
                    @endforeach
                </div>
            </div>

            <div class="mt-3">
                @if (filled($user->man_no))<span class="pf-chip"><i class="fas fa-id-badge"></i>Man no. {{ $user->man_no }}</span>@endif
                @if (filled($user->email))
                    <a class="pf-chip" href="mailto:{{ $user->email }}"><i class="fas fa-envelope"></i>{{ $user->email }}</a>
                @endif
                @if ($seeAll && filled($user->mobile_no))
                    <span class="pf-chip" title="{{ $isOwner ? 'Only you can see this' : 'Private: visible to you because of your role' }}"><i class="fas fa-phone"></i>{{ $user->mobile_no }}</span>
                @endif
                @if (filled($user->station))<span class="pf-chip"><i class="fas fa-map-marker-alt"></i>{{ $user->station }}</span>@endif
                @if (filled($user->grade))<span class="pf-chip"><i class="fas fa-layer-group"></i>Grade {{ $user->grade }}</span>@endif
            </div>
        </div>

        @if ($hasItems)
            <div class="pf-stats">
                <div class="pf-stat">
                    <div class="num">{{ number_format($activity['items']) }}</div>
                    <div class="lbl">{{ $isOwner ? 'My items' : 'Items' }}</div>
                </div>
                <div class="pf-stat">
                    <div class="num" title="{{ number_format($activity['budget'], 2) }}">{{ number_format($activity['budget'], 2) }}</div>
                    <div class="lbl">Total budget</div>
                </div>
                <div class="pf-stat">
                    <div class="num">{{ $activity['first']?->format('d M Y') ?? '—' }}</div>
                    <div class="lbl">First submission</div>
                </div>
                <div class="pf-stat">
                    <div class="num">{{ $activity['last']?->format('d M Y') ?? '—' }}</div>
                    <div class="lbl">Latest submission</div>
                </div>
            </div>
        @endif
    </div>

    <div class="row">
        {{-- ====================================================== Private details (role based) --}}
        @if ($seeAll && ! $isOwner)
            <div class="col-12 mt-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h3 class="card-title font-weight-bold"><i class="fas fa-user-lock mr-1"></i> Private details</h3>
                        <small class="text-muted ml-2">Visible to you because of your role</small>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <dl class="pf-dl col-md-6">
                                <dt>NRC</dt><dd>{{ $val($user->nrc) }}</dd>
                                <dt>Date of birth</dt><dd>{{ $day($user->dob) }}</dd>
                                <dt>Sex</dt><dd>{{ $val($user->sex) }}</dd>
                                <dt>Phone</dt><dd>{{ $val($user->mobile_no) }}</dd>
                            </dl>
                            <dl class="pf-dl col-md-6">
                                <dt>Job code</dt><dd>{{ $val($user->job_code) }}</dd>
                                <dt>Group type</dt><dd>{{ $val($user->group_type) }}</dd>
                                <dt>Contract</dt><dd>{{ $val($user->contract_type) }}</dd>
                                <dt>Contract period</dt><dd>{{ $day($user->con_wef_date) }} &ndash; {{ $day($user->con_wet_date) }}</dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- ====================================================== Activity --}}
        <div class="col-12">
            @if (! $hasManNo)
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-muted">
                        {{ $isOwner ? 'Your' : 'This' }} profile has no man number yet, so submissions cannot be matched.
                        @if ($isOwner) Sign out and back in to refresh it from HR, or contact the ICT service desk. @endif
                    </div>
                </div>
            @elseif (! $hasItems)
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center text-muted py-5">
                        <i class="far fa-folder-open fa-3x mb-3"></i>
                        <div class="h5">No submissions yet</div>
                        <div>{{ $isOwner ? 'You have' : 'This person has' }} not uploaded or entered any items yet.</div>
                    </div>
                </div>
            @else
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white pb-0 border-bottom-0">
                        @if ($canManageSubmissions)
                            <ul class="nav nav-tabs pf-tabs border-bottom-0">
                                <li class="nav-item">
                                    <a class="nav-link" :class="{ active: tab === 'recent' }" x-on:click.prevent="tab = 'recent'">
                                        <i class="fas fa-history mr-1"></i> Recent submissions
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" :class="{ active: tab === 'manage' }" x-on:click.prevent="tab = 'manage'">
                                        <i class="fas fa-tasks mr-1"></i> Manage by plan
                                    </a>
                                </li>
                            </ul>
                        @else
                            <h3 class="card-title font-weight-bold py-2"><i class="fas fa-file-invoice mr-1"></i> Submissions</h3>
                        @endif
                    </div>

                    <div x-show="tab === 'recent'">
                        <div class="card-body pb-2">
                            <div class="row">
                                @foreach ($activity['kinds'] as $kind => $count)
                                    @php $percent = $activity['items'] > 0 ? round($count / $activity['items'] * 100) : 0; @endphp
                                    <div class="col-sm-4 mb-3">
                                        <div class="d-flex justify-content-between small">
                                            <span><i class="fas {{ $kindIcons[$kind] ?? 'fa-file' }} text-{{ $kindColors[$kind] ?? 'secondary' }} mr-1"></i>{{ $kindLabels[$kind] ?? ucfirst($kind) }}s</span>
                                            <b>{{ number_format($count) }}</b>
                                        </div>
                                        <div class="pf-bar mt-1"><span class="bg-{{ $kindColors[$kind] ?? 'secondary' }}" style="width: {{ $percent }}%"></span></div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="thead-light">
                                <tr>
                                    <th>Type</th>
                                    <th>Code</th>
                                    <th>Description</th>
                                    <th>Plan</th>
                                    <th class="text-right">Budget</th>
                                    <th>Added</th>
                                    <th></th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach ($recent as $item)
                                    <tr wire:key="recent-{{ $item['id'] }}">
                                        <td class="text-nowrap">
                                            <i class="fas {{ $kindIcons[$item['kind']] ?? 'fa-file' }} text-{{ $kindColors[$item['kind']] ?? 'secondary' }} mr-1"></i>{{ $kindLabels[$item['kind']] ?? ucfirst($item['kind']) }}
                                        </td>
                                        <td>{{ $item['code'] !== '' ? $item['code'] : '—' }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($item['description'], 80) ?: '—' }}
                                            @if ($item['unit'] !== '')<div class="text-muted small">{{ $item['unit'] }}</div>@endif
                                        </td>
                                        <td class="text-nowrap">{{ $item['year'] !== '' ? $item['year'] : '—' }}</td>
                                        <td class="text-right text-nowrap">{{ number_format($item['budget'], 2) }}</td>
                                        <td class="text-nowrap">{{ $item['at']?->format('d M Y') ?? '—' }}</td>
                                        <td class="text-right">
                                            @if ($canManageSubmissions && in_array($item['kind'], ['article', 'account', 'project'], true))
                                                <a href="{{ route('submission.' . $item['kind'] . '.edit', $item['id']) }}"
                                                   class="btn btn-xs btn-outline-secondary">Edit</a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="card-footer bg-white text-muted small">
                            Showing the {{ $recent->count() }} most recent of {{ number_format($activity['items']) }} items.
                            @if ($canManageSubmissions)
                                <a href="#" x-on:click.prevent="tab = 'manage'">Manage or delete by plan</a>
                            @endif
                        </div>
                    </div>

                    @if ($canManageSubmissions)
                        <div x-show="tab === 'manage'" style="display:none">
                            <livewire:profile.my-submissions :man-no="$user->man_no" :key="'subs-' . $user->man_no" />
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>

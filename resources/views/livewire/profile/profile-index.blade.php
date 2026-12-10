<div class="container-fluid">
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
    @endphp

    <div class="row">
        {{-- Left: identity card --}}
        <div class="col-md-4">
            <div class="card card-success card-outline">
                <div class="card-body box-profile">
                    <div class="text-center mb-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success text-white"
                              style="width:84px;height:84px;font-size:2rem;font-weight:600">{{ $initials }}</span>
                    </div>
                    <h3 class="profile-username text-center mb-0">{{ $user->name ?: $user->username }}</h3>
                    <p class="text-muted text-center mb-2">{{ $user->job_title ?: 'No job title on record' }}</p>
                    <p class="text-center mb-3">
                        <span class="badge badge-{{ $status['class'] }}">{{ $status['label'] }}</span>
                        @if ($status['note'])<small class="text-muted">{{ $status['note'] }}</small>@endif
                        @foreach ($roles as $role)
                            <span class="badge badge-info">{{ $role }}</span>
                        @endforeach
                    </p>

                    <ul class="list-group list-group-unbordered mb-0">
                        <li class="list-group-item"><b>Man no.</b> <span class="float-right">{{ $val($user->man_no) }}</span></li>
                        <li class="list-group-item"><b>Username</b> <span class="float-right">{{ $val($user->username) }}</span></li>
                        <li class="list-group-item"><b>Grade</b> <span class="float-right">{{ $val($user->grade) }}</span></li>
                        <li class="list-group-item"><b>Station</b> <span class="float-right">{{ $val($user->station) }}</span></li>
                    </ul>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-address-card mr-1"></i> Contact</h3></div>
                <div class="card-body">
                    <p class="{{ $isOwner ? 'mb-2' : 'mb-0' }}"><i class="fas fa-envelope text-muted mr-2"></i>
                        @if (filled($user->email))
                            <a href="mailto:{{ $user->email }}">{{ $user->email }}</a>
                        @else {{ $val(null) }} @endif
                    </p>
                    @if ($isOwner)
                        <p class="mb-0"><i class="fas fa-phone text-muted mr-2"></i>{{ $val($user->mobile_no) }}
                            <span class="badge badge-light border ml-1" title="Only you can see this"><i class="fas fa-lock"></i> private</span></p>
                    @endif
                </div>
            </div>

            @if ($isOwner)
                <div class="callout callout-info">
                    <p class="mb-0 small">
                        Your details come from HR (PHCMS) and Active Directory, so they cannot be edited here.
                        Your password is managed by ZESCO&rsquo;s Active Directory. To change either, contact HR or the ICT service desk.
                        Your phone number, NRC and employment details are visible only to you.
                    </p>
                </div>
            @endif
        </div>

        {{-- Right: organisation, employment, activity --}}
        <div class="col-md-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-sitemap mr-1"></i> Organisation</h3></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-6 mb-3">
                            <div class="text-muted small">Business unit</div>
                            <div>{{ $val($user->bu_name) }} @if (filled($user->bu_code))<span class="text-muted">({{ $user->bu_code }})</span>@endif</div>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <div class="text-muted small">Cost centre</div>
                            <div>{{ $val($user->cc_name) }} @if (filled($user->cc_code))<span class="text-muted">({{ $user->cc_code }})</span>@endif</div>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <div class="text-muted small">Directorate</div>
                            <div>{{ $val($user->directorate) }}</div>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <div class="text-muted small">Functional section</div>
                            <div>{{ $val($user->functional_section) }}</div>
                        </div>
                        <div class="col-sm-6 mb-0">
                            <div class="text-muted small">Location</div>
                            <div>{{ $val($user->location) }}</div>
                        </div>
                        <div class="col-sm-6 mb-0">
                            <div class="text-muted small">Position</div>
                            <div>{{ $val($user->position ?: $user->job_title) }}</div>
                        </div>
                    </div>
                </div>
            </div>

            @if ($isOwner)
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-briefcase mr-1"></i> Employment</h3>
                    <span class="badge badge-light border float-right" title="Only you can see this"><i class="fas fa-lock"></i> private</span>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-4 mb-3">
                            <div class="text-muted small">Contract type</div>
                            <div>{{ $val($user->contract_type) }}</div>
                        </div>
                        <div class="col-sm-4 mb-3">
                            <div class="text-muted small">Contract starts</div>
                            <div>{{ $day($user->con_wef_date) }}</div>
                        </div>
                        <div class="col-sm-4 mb-3">
                            <div class="text-muted small">Contract ends</div>
                            <div>{{ $day($user->con_wet_date) }}</div>
                        </div>
                        <div class="col-sm-4 mb-0">
                            <div class="text-muted small">Group</div>
                            <div>{{ $val($user->group_type) }}</div>
                        </div>
                        <div class="col-sm-4 mb-0">
                            <div class="text-muted small">NRC</div>
                            <div>{{ $val($user->nrc) }}</div>
                        </div>
                        <div class="col-sm-4 mb-0">
                            <div class="text-muted small">Date of birth</div>
                            <div>{{ $day($user->dob) }}</div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-file-invoice mr-1"></i> {{ $isOwner ? 'My submissions' : 'Submissions' }}</h3></div>
                @if (! $hasManNo)
                    <div class="card-body text-muted">
                        {{ $isOwner ? 'Your' : 'This' }} profile has no man number yet, so submissions cannot be matched.
                        @if ($isOwner) Sign out and back in to refresh it from HR, or contact the ICT service desk. @endif
                    </div>
                @elseif (! $activity || $activity['items'] === 0)
                    <div class="card-body text-center text-muted py-4">
                        <i class="far fa-folder-open fa-2x mb-2"></i>
                        <div>{{ $isOwner ? 'You have' : 'This person has' }} not uploaded or entered any items yet.</div>
                    </div>
                @else
                    <div class="card-body pb-0">
                        <div class="row text-center">
                            <div class="col-6 col-md-3 mb-3">
                                <div class="h4 mb-0">{{ number_format($activity['items']) }}</div>
                                <div class="text-muted small">Items</div>
                            </div>
                            <div class="col-6 col-md-3 mb-3">
                                <div class="h4 mb-0">{{ number_format($activity['budget'], 2) }}</div>
                                <div class="text-muted small">Total budget</div>
                            </div>
                            <div class="col-6 col-md-3 mb-3">
                                <div class="h6 mb-0">{{ $activity['first']?->format('d M Y') ?? '—' }}</div>
                                <div class="text-muted small">First submission</div>
                            </div>
                            <div class="col-6 col-md-3 mb-3">
                                <div class="h6 mb-0">{{ $activity['last']?->format('d M Y') ?? '—' }}</div>
                                <div class="text-muted small">Latest submission</div>
                            </div>
                        </div>
                        <p class="mb-3">
                            @foreach ($activity['kinds'] as $kind => $count)
                                <span class="badge badge-light border mr-1">{{ $kindLabels[$kind] ?? ucfirst($kind) }}: {{ number_format($count) }}</span>
                            @endforeach
                        </p>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="thead-light">
                            <tr>
                                <th>Type</th>
                                <th>Code</th>
                                <th>Description</th>
                                <th class="text-right">Budget</th>
                                <th>Added</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($recent as $item)
                                <tr wire:key="recent-{{ $item['id'] }}">
                                    <td>{{ $kindLabels[$item['kind']] ?? ucfirst($item['kind']) }}</td>
                                    <td>{{ $item['code'] !== '' ? $item['code'] : '—' }}</td>
                                    <td>{{ \Illuminate\Support\Str::limit($item['description'], 60) ?: '—' }}
                                        @if ($item['unit'] !== '')<div class="text-muted small">{{ $item['unit'] }}</div>@endif
                                    </td>
                                    <td class="text-right">{{ number_format($item['budget'], 2) }}</td>
                                    <td class="text-nowrap">{{ $item['at']?->format('d M Y') ?? '—' }}</td>
                                    <td class="text-right">
                                        @if ($isOwner && in_array($item['kind'], ['article', 'account', 'project'], true))
                                            <a href="{{ route('submission.' . $item['kind'] . '.edit', $item['id']) }}"
                                               class="btn btn-xs btn-outline-secondary">Edit</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer text-muted small">
                        Showing the {{ $recent->count() }} most recent of {{ number_format($activity['items']) }} items.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

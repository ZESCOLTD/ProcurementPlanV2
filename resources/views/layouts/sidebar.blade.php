@php
    $user = Auth::user();
    $isAdmin = trim((string)($user?->man_no)) === '76285' || \App\Support\Access::isSuperAdmin($user);
    $canUsers = \App\Support\Access::allowsAny($user, 'users.view', 'users.manage');
    $canRoles = \App\Support\Access::allows($user, 'roles.manage');
    $budgetYear = session('current_budget');
    $planVersion = session('version');
    $projectsReady = \App\Http\Middleware\EnsureProjectSubmissionsReady::isReady();

    // One place to describe the menu. A group opens itself (and lights up) when one of its pages is open.
    $tier = function (string $prefix, array $levels = ['group', 'sub-group', 'class', 'article', 'item']) {
        $labels = ['group' => 'Group', 'sub-group' => 'Sub Group', 'class' => 'Class', 'article' => 'Article', 'item' => 'Items'];

        return array_map(fn ($level) => [
            'label' => $labels[$level],
            'route' => "$prefix.$level.index",
            'match' => ["$prefix.$level.*"],
        ], $levels);
    };

    // An aggregation: its overview first, the five levels, then the account and project sections.
    $aggregationMenu = fn (string $prefix) => array_values(array_filter(array_merge(
        [['label' => 'Dashboard', 'route' => "$prefix.dashboard", 'match' => ["$prefix.dashboard"]]],
        $tier($prefix),
        [['label' => 'Accounts', 'route' => "$prefix.account.index", 'match' => ["$prefix.account.*", $prefix === 'corporate' ? 'corporate.account-code.*' : "$prefix.account.*"]]],
        [$projectsReady ? ['label' => 'Projects', 'route' => "$prefix.project.index", 'match' => ["$prefix.project.*"]] : null]
    )));

    $menu = [
        ['header' => 'Overview'],
        ['label' => 'Dashboard', 'icon' => 'fas fa-tachometer-alt', 'route' => 'home', 'match' => ['home']],
        [
            'label' => 'Budget year', 'icon' => 'far fa-calendar-alt', 'route' => 'budget.index', 'match' => ['budget.*'],
            'badge' => $budgetYear ? $budgetYear . ($planVersion ? ' v' . $planVersion : '') : 'Select',
            'badge_class' => $budgetYear ? 'badge-success' : 'badge-warning',
        ],

        ['header' => 'Submissions'],
        ['label' => 'All submissions', 'icon' => 'fas fa-list', 'route' => 'submission.all.index', 'match' => ['submission.all.*']],
        ['label' => 'Articles', 'icon' => 'fas fa-boxes', 'route' => 'submission.article.index', 'match' => ['submission.article.*']],
        ['label' => 'Accounts', 'icon' => 'fas fa-file-invoice-dollar', 'route' => 'submission.account.index', 'match' => ['submission.account.*']],
        $projectsReady
            ? ['label' => 'Projects', 'icon' => 'fas fa-project-diagram', 'route' => 'submission.project.index', 'match' => ['submission.project.*']]
            : null,

        ['header' => 'Aggregation'],
        [
            'label' => 'Corporate', 'icon' => 'fas fa-building',
            'children' => $aggregationMenu('corporate'),
        ],
        $isAdmin ? ['label' => 'Directorate', 'icon' => 'fas fa-sitemap', 'children' => $aggregationMenu('directorate')] : null,
        $isAdmin ? ['label' => 'BU/CC', 'icon' => 'fas fa-network-wired', 'children' => $aggregationMenu('bu-cc')] : null,

        ['header' => 'Analysis'],
        ['label' => 'Submission analysis', 'icon' => 'fas fa-search-dollar', 'route' => 'analysis.index', 'match' => ['analysis.*']],

        ['header' => 'Schedule'],
        [
            'label' => 'Article', 'icon' => 'fas fa-calendar-check',
            'children' => $tier('schedule', ['group', 'sub-group', 'class', 'article']),
        ],
        [
            'label' => 'Account', 'icon' => 'fas fa-calendar-alt',
            'children' => [['label' => 'Account Code', 'route' => 'schedule.account.index', 'match' => ['schedule.account.*']]],
        ],

        $isAdmin ? ['header' => 'Reference data'] : null,
        $isAdmin ? [
            'label' => 'Accounts', 'icon' => 'fas fa-folder',
            'children' => [
                ['label' => 'Report line Category', 'route' => 'reporting-line-category.index', 'match' => ['reporting-line-category.*']],
                ['label' => 'Reporting Line', 'route' => 'reporting-line.index', 'match' => ['reporting-line.*']],
                ['label' => 'Accounts', 'route' => 'accounts.index', 'match' => ['accounts.*']],
            ],
        ] : null,

        $isAdmin ? ['header' => 'Aggregation by Submission'] : null,
        $isAdmin ? [
            'label' => 'Corporate', 'icon' => 'fas fa-layer-group',
            'children' => $tier('submission.corporate', ['group', 'sub-group', 'class', 'article']),
        ] : null,

        ($canUsers || $canRoles) ? ['header' => 'Administration'] : null,
        $canUsers ? ['label' => 'Users', 'icon' => 'fas fa-users-cog', 'route' => 'admin.users', 'match' => ['admin.users']] : null,
        $canRoles ? ['label' => 'Roles', 'icon' => 'fas fa-user-shield', 'route' => 'admin.roles', 'match' => ['admin.roles']] : null,
    ];

    $menu = array_values(array_filter($menu));

    $isActive = fn (array $item) => !empty($item['match']) && Route::is(...$item['match']);
    $exists = fn (array $item) => !empty($item['route']) && Route::has($item['route']);
@endphp

<!-- Main Sidebar Container -->
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="{{ route('home') }}" class="brand-link">
        <img src="{{ asset('assets-dashboard/dist/img/logo/zesco_logo.png') }}" alt="ZESCO logo"
             class="brand-image img-circle elevation-3" style="opacity: .8">
        <span class="brand-text font-weight-light">{{ \Illuminate\Support\Str::upper(config('app.name')) }}</span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Sidebar user panel -->
        <div class="user-panel mt-3 pb-3 mb-3 d-flex">
            <div class="image">
                <img src="{{ asset('assets-dashboard/dist/img/face/face-0.jpg') }}" class="img-circle elevation-2" alt="">
            </div>
            <div class="info" style="min-width: 0;">
                <a href="{{ route('profile') }}" class="d-block text-truncate" title="My profile">{{ $user?->name ?: 'Account' }}</a>
                @if ($user?->job_title)
                    <small class="d-block text-truncate text-muted">{{ $user->job_title }}</small>
                @endif
            </div>
        </div>

        <!-- Sidebar Menu -->
        <nav class="mt-2" aria-label="Main menu">
            <ul class="nav nav-pills nav-sidebar nav-child-indent flex-column" data-widget="treeview" role="menu"
                data-accordion="false">
                @foreach ($menu as $item)
                    @if (isset($item['header']))
                        <li class="nav-header text-bold text-uppercase">{{ $item['header'] }}</li>
                    @elseif (isset($item['children']))
                        @php
                            $children = array_values(array_filter($item['children'], $exists));
                            $open = collect($children)->contains($isActive);
                        @endphp
                        @continue(count($children) === 0)
                        <li class="nav-item {{ $open ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $open ? 'active' : '' }}">
                                <i class="nav-icon {{ $item['icon'] }}"></i>
                                <p>
                                    {{ $item['label'] }}
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                @foreach ($children as $child)
                                    <li class="nav-item">
                                        <a href="{{ route($child['route']) }}" class="nav-link {{ $isActive($child) ? 'active' : '' }}"
                                           @if ($isActive($child)) aria-current="page" @endif>
                                            <i class="far fa-circle nav-icon text-green"></i>
                                            <p>{{ $child['label'] }}</p>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @elseif ($exists($item))
                        <li class="nav-item">
                            <a href="{{ route($item['route']) }}" class="nav-link {{ $isActive($item) ? 'active' : '' }}"
                               @if ($isActive($item)) aria-current="page" @endif>
                                <i class="nav-icon {{ $item['icon'] }}"></i>
                                <p>
                                    {{ $item['label'] }}
                                    @isset($item['badge'])
                                        <span class="right badge {{ $item['badge_class'] ?? 'badge-info' }}">{{ $item['badge'] }}</span>
                                    @endisset
                                </p>
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>
        </nav>
        <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
</aside>

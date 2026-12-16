@php
    $user = Auth::user();
    $fullName = $user?->getFullnameAttribute() ?: 'Account';
    $scopePlan = \App\Support\ActiveScope::plan();
    $scopePlans = \App\Support\ActiveScope::plans();
    $scopeDirectorate = \App\Support\ActiveScope::directorate();
    $scopeDirectorates = \App\Support\ActiveScope::directorates();
    $onSubmissions = Route::is('submission.*');
@endphp

<nav class="main-header navbar navbar-expand navbar-white navbar-light" aria-label="Top navigation">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#" role="button" aria-label="Toggle sidebar">
                <i class="fas fa-bars" aria-hidden="true"></i>
            </a>
        </li>

        <li class="nav-item d-none d-md-inline-block">
            <a href="{{ route('home') }}" class="nav-link font-weight-bold">Home</a>
        </li>

        {{-- Plan and directorate: chosen here once, every page follows --}}
        <li class="nav-item d-flex align-items-center ml-1">
            <form method="POST" action="{{ route('scope.update') }}" class="form-inline flex-nowrap" id="scope-form">
                @csrf
                <label class="sr-only" for="scope-plan">Plan</label>
                <div class="input-group input-group-sm mr-1" title="Plan: every page shows this budget year and version">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-white"><i class="far fa-calendar-alt" aria-hidden="true"></i></span>
                    </div>
                    <select id="scope-plan" name="plan" class="form-control form-control-sm" style="max-width: 11rem;"
                            onchange="this.form.submit()">
                        @if ($scopePlan === '')
                            <option value="" selected disabled>Select plan</option>
                        @endif
                        @foreach ($scopePlans as $option)
                            <option value="{{ $option['value'] }}" @selected($option['value'] === $scopePlan)>{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <label class="sr-only" for="scope-directorate">Directorate</label>
                <div class="input-group input-group-sm" title="Directorate: every page shows only this directorate">
                    <div class="input-group-prepend">
                        <span class="input-group-text {{ $scopeDirectorate !== '' ? 'bg-success text-white' : 'bg-white' }}"><i class="fas fa-sitemap" aria-hidden="true"></i></span>
                    </div>
                    <select id="scope-directorate" name="directorate" class="form-control form-control-sm" style="max-width: 16rem;"
                            onchange="this.form.submit()">
                        <option value="">All directorates</option>
                        @foreach ($scopeDirectorates as $name)
                            <option value="{{ $name }}" @selected($name === $scopeDirectorate)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <noscript><button type="submit" class="btn btn-sm btn-outline-secondary ml-1">Apply</button></noscript>
            </form>
        </li>

        {{-- Quick access to the procurement plan submissions --}}
        <li class="nav-item dropdown d-none d-sm-inline-block ml-2">
            <a href="#" id="submissions-menu" class="nav-link dropdown-toggle {{ $onSubmissions ? 'text-success font-weight-bold' : '' }}"
               data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                Procurement plan
            </a>
            <div class="dropdown-menu" aria-labelledby="submissions-menu">
                <h6 class="dropdown-header">View</h6>
                <a class="dropdown-item {{ Route::is('submission.all.index') ? 'active' : '' }}"
                   href="{{ route('submission.all.index') }}">All submissions</a>
                <a class="dropdown-item {{ Route::is('submission.article.index') ? 'active' : '' }}"
                   href="{{ route('submission.article.index') }}">Articles</a>
                <a class="dropdown-item {{ Route::is('submission.account.index') ? 'active' : '' }}"
                   href="{{ route('submission.account.index') }}">Accounts</a>
                <a class="dropdown-item {{ Route::is('submission.project.index') ? 'active' : '' }}"
                   href="{{ route('submission.project.index') }}">Projects</a>
                <div class="dropdown-divider"></div>
                <h6 class="dropdown-header">Upload</h6>
                <a class="dropdown-item {{ Route::is('submission.article.upload.show') ? 'active' : '' }}"
                   href="{{ route('submission.article.upload.show') }}">Upload articles</a>
                <a class="dropdown-item {{ Route::is('submission.account.upload.show') ? 'active' : '' }}"
                   href="{{ route('submission.account.upload.show') }}">Upload accounts</a>
                <a class="dropdown-item {{ Route::is('submission.project.upload.show') ? 'active' : '' }}"
                   href="{{ route('submission.project.upload.show') }}">Upload projects</a>
                <div class="dropdown-divider"></div>
                <h6 class="dropdown-header">Templates</h6>
                <a class="dropdown-item" href="{{ route('submission.article.upload.template') }}">
                    <i class="fas fa-download fa-fw mr-1" aria-hidden="true"></i> Article template
                </a>
                <a class="dropdown-item" href="{{ route('submission.account.upload.template') }}">
                    <i class="fas fa-download fa-fw mr-1" aria-hidden="true"></i> Account template
                </a>
                <a class="dropdown-item" href="{{ route('submission.project.upload.template') }}">
                    <i class="fas fa-download fa-fw mr-1" aria-hidden="true"></i> Project template
                </a>
            </div>
        </li>
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto">
        <!-- User account -->
        <li class="nav-item dropdown user-menu">
            <a href="#" class="nav-link dropdown-toggle d-flex align-items-center" data-toggle="dropdown"
               role="button" aria-haspopup="true" aria-expanded="false">
                <img src="{{ asset('assets-dashboard/dist/img/face/face-0.jpg') }}" class="user-image" alt="">
                <span class="d-none d-md-inline">{{ $fullName }}</span>
            </a>
            <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                <li class="user-header bg-gradient-green" style="height: auto">
                    <img src="{{ asset('assets-dashboard/dist/img/face/face-0.jpg') }}" class="img-circle" alt="">
                    <p>
                        {{ $fullName }}
                        @if ($user?->job_title)<br>{{ $user->job_title }}@endif
                        @if ($user?->grade)<br>{{ $user->grade }}@endif
                    </p>
                </li>
                <li class="card-footer">
                    <a href="{{ route('profile') }}" class="btn btn-default btn-flat float-left">
                        <i class="fas fa-user mr-1" aria-hidden="true"></i> {{ __('My profile') }}
                    </a>
                    <a href="{{ route('logout') }}" class="btn btn-default btn-flat float-right"
                       onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                        <i class="fas fa-sign-out-alt mr-1" aria-hidden="true"></i> {{ __('Logout') }}
                    </a>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                        @csrf
                    </form>
                </li>
            </ul>
        </li>
    </ul>
</nav>

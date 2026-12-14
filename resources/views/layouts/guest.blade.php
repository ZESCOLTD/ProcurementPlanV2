<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', __('Sign in')) | {{ config('app.name', 'Procurement Plan System') }}</title>

    <link rel="icon" href="{{ asset('assets-dashboard/dist/img/logo/ZESCONEW.png') }}">
    <link rel="stylesheet" href="{{ asset('assets-dashboard/plugins/fontawesome-free/css/all.min.css') }}">

    {{-- Self-contained on purpose: the sign-in pages load nothing but this block and Font Awesome. --}}
    <style>
        :root {
            --brand: #0b6e4f;
            --brand-dark: #07503a;
            --brand-light: #e7f4ee;
            --ink: #1f2933;
            --muted: #6b7785;
            --line: #d9e0e6;
            --danger: #c0392b;
            --danger-bg: #fdecea;
            --success-bg: #e7f4ee;
        }

        *, *::before, *::after { box-sizing: border-box; }

        html, body { height: 100%; }

        body {
            margin: 0;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 16px;
            line-height: 1.5;
            color: var(--ink);
            background: #f4f7f6;
            -webkit-font-smoothing: antialiased;
        }

        .auth { display: flex; min-height: 100vh; }

        /* ---- brand panel ------------------------------------------------------------------ */
        .auth-brand {
            position: relative;
            flex: 1 1 46%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 3rem 3.5rem;
            color: #fff;
            overflow: hidden;
            background:
                radial-gradient(circle at 15% 10%, rgba(255, 255, 255, .12), transparent 45%),
                linear-gradient(155deg, var(--brand) 0%, var(--brand-dark) 100%);
        }

        .auth-brand::before,
        .auth-brand::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, .06);
            pointer-events: none;
        }
        .auth-brand::before { width: 420px; height: 420px; right: -160px; bottom: -140px; }
        .auth-brand::after { width: 220px; height: 220px; right: 120px; bottom: 90px; }

        .auth-brand > * { position: relative; z-index: 1; }

        .auth-brand-top { display: flex; align-items: center; gap: .85rem; }
        .auth-brand-top img {
            height: 52px; width: auto; padding: 6px; background: #fff; border-radius: 10px;
        }
        .auth-brand-top span { font-weight: 700; letter-spacing: .04em; text-transform: uppercase; font-size: .95rem; }

        .auth-brand h1 { margin: 0 0 1rem; font-size: 2.35rem; line-height: 1.15; font-weight: 700; }
        .auth-brand p.lead { margin: 0 0 2rem; max-width: 30rem; font-size: 1.05rem; color: rgba(255, 255, 255, .85); }

        .auth-points { list-style: none; margin: 0; padding: 0; display: grid; gap: .9rem; max-width: 30rem; }
        .auth-points li { display: flex; gap: .85rem; align-items: flex-start; color: rgba(255, 255, 255, .92); }
        .auth-points i {
            flex: 0 0 2.1rem; height: 2.1rem; display: inline-flex; align-items: center; justify-content: center;
            border-radius: 50%; background: rgba(255, 255, 255, .15); font-size: .85rem;
        }
        .auth-points strong { display: block; color: #fff; }
        .auth-points small { color: rgba(255, 255, 255, .75); font-size: .85rem; }

        .auth-brand-foot { font-size: .85rem; color: rgba(255, 255, 255, .7); }

        /* ---- form panel ------------------------------------------------------------------- */
        .auth-form-wrap {
            flex: 1 1 54%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.25rem;
        }

        .auth-card {
            width: 100%;
            max-width: 26rem;
            padding: 2.25rem 2.25rem 2rem;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 16px;
            box-shadow: 0 18px 40px -22px rgba(7, 80, 58, .35);
        }

        .auth-logo-mobile { display: none; text-align: center; margin-bottom: 1.25rem; }
        .auth-logo-mobile img { height: 64px; }

        .auth-card h2 { margin: 0 0 .35rem; font-size: 1.55rem; font-weight: 700; }
        .auth-card .subtitle { margin: 0 0 1.5rem; color: var(--muted); font-size: .95rem; }

        .auth-field { margin-bottom: 1.1rem; }
        .auth-field label { display: block; margin-bottom: .35rem; font-size: .875rem; font-weight: 600; }

        .auth-input { position: relative; }
        .auth-input > i.lead-icon {
            position: absolute; left: .95rem; top: 50%; transform: translateY(-50%);
            color: #93a1ad; font-size: .9rem; pointer-events: none;
        }
        .auth-input input {
            width: 100%;
            height: 2.9rem;
            padding: 0 2.75rem 0 2.6rem;
            font: inherit;
            color: var(--ink);
            background: #fbfcfd;
            border: 1px solid var(--line);
            border-radius: 10px;
            transition: border-color .15s, box-shadow .15s, background .15s;
        }
        .auth-input input::placeholder { color: #a3afb9; }
        .auth-input input:hover { border-color: #b9c4cd; }
        .auth-input input:focus {
            outline: none; background: #fff; border-color: var(--brand);
            box-shadow: 0 0 0 4px rgba(11, 110, 79, .15);
        }
        .auth-input input.is-invalid { border-color: var(--danger); background: #fffafa; }
        .auth-input input.is-invalid:focus { box-shadow: 0 0 0 4px rgba(192, 57, 43, .15); }

        .auth-toggle {
            position: absolute; right: .3rem; top: 50%; transform: translateY(-50%);
            width: 2.3rem; height: 2.3rem; border: 0; border-radius: 8px;
            background: transparent; color: #93a1ad; cursor: pointer;
        }
        .auth-toggle:hover { color: var(--brand); background: var(--brand-light); }
        .auth-toggle:focus-visible { outline: 2px solid var(--brand); }

        .auth-check { display: flex; align-items: center; gap: .55rem; margin: .25rem 0 1.4rem; font-size: .9rem; color: var(--muted); }
        .auth-check input { width: 1.05rem; height: 1.05rem; accent-color: var(--brand); }

        .auth-btn {
            display: flex; align-items: center; justify-content: center; gap: .55rem;
            width: 100%; height: 2.9rem; padding: 0 1rem;
            font: inherit; font-weight: 600; color: #fff; text-decoration: none;
            background: var(--brand); border: 0; border-radius: 10px; cursor: pointer;
            transition: background .15s, transform .05s, box-shadow .15s;
        }
        .auth-btn:hover { background: var(--brand-dark); color: #fff; }
        .auth-btn:active { transform: translateY(1px); }
        .auth-btn:focus-visible { outline: 3px solid rgba(11, 110, 79, .35); outline-offset: 2px; }
        .auth-btn[disabled] { opacity: .75; cursor: progress; }

        .auth-btn.secondary { color: var(--ink); background: #fff; border: 1px solid var(--line); }
        .auth-btn.secondary:hover { background: #f4f7f6; }

        .auth-links { margin-top: 1.1rem; text-align: center; font-size: .9rem; }
        .auth-links a { color: var(--brand); font-weight: 600; text-decoration: none; }
        .auth-links a:hover { text-decoration: underline; }

        .auth-alert {
            display: flex; gap: .7rem; margin-bottom: 1.25rem; padding: .8rem .95rem;
            border-radius: 10px; font-size: .9rem; border: 1px solid transparent;
        }
        .auth-alert i { margin-top: .2rem; }
        .auth-alert ul { margin: .25rem 0 0; padding-left: 1.1rem; }
        .auth-alert.danger { background: var(--danger-bg); border-color: #f5c6c0; color: #8e2b20; }
        .auth-alert.success { background: var(--success-bg); border-color: #b9dfcc; color: var(--brand-dark); }

        .auth-note {
            margin: 1.25rem 0 0; padding-top: 1.1rem; border-top: 1px solid var(--line);
            font-size: .8rem; color: var(--muted); text-align: center;
        }

        .auth-copy { margin-top: 1.5rem; font-size: .8rem; color: var(--muted); text-align: center; }

        .auth-spin { animation: auth-spin 0.8s linear infinite; }
        @keyframes auth-spin { to { transform: rotate(360deg); } }

        /* ---- smaller screens -------------------------------------------------------------- */
        @media (max-width: 991.98px) {
            .auth { flex-direction: column; }
            .auth-brand { flex: none; padding: 1.75rem 1.5rem 2rem; }
            .auth-brand h1 { font-size: 1.6rem; margin-bottom: .5rem; }
            .auth-brand p.lead { margin-bottom: 0; font-size: .95rem; }
            .auth-points, .auth-brand-foot, .auth-brand-top span { display: none; }
            .auth-brand-top { margin-bottom: 1.25rem; }
            .auth-form-wrap { flex: 1 1 auto; align-items: stretch; padding: 1.25rem 1rem 2rem; }
            .auth-card { max-width: none; margin: -2.25rem 0 0; position: relative; padding: 1.75rem 1.4rem 1.5rem; }
        }

        @media (max-width: 575.98px) {
            .auth-brand-top img { height: 44px; }
        }

        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; animation: none !important; }
        }
    </style>
</head>
<body>
<div class="auth">
    <aside class="auth-brand">
        <div class="auth-brand-top">
            <img src="{{ asset('assets-dashboard/dist/img/logo/ZESCO_removebg.png') }}" alt="ZESCO">
            <span>ZESCO Limited</span>
        </div>

        <div>
            <h1>{{ config('app.name', 'Procurement Plan System') }}</h1>
            <p class="lead">Plan, consolidate and track the corporate procurement plan in one place.</p>

            <ul class="auth-points">
                <li>
                    <i class="fas fa-layer-group" aria-hidden="true"></i>
                    <span><strong>One plan, every level</strong><small>Group, sub group, class, article and item, by corporate, business unit and directorate.</small></span>
                </li>
                <li>
                    <i class="fas fa-file-excel" aria-hidden="true"></i>
                    <span><strong>Fast Excel exports</strong><small>Download exactly what the filters and sort on screen show.</small></span>
                </li>
                <li>
                    <i class="fas fa-shield-alt" aria-hidden="true"></i>
                    <span><strong>Sign in with your computer credentials</strong><small>Your network username and password.</small></span>
                </li>
            </ul>
        </div>

        <div class="auth-brand-foot">&copy; {{ date('Y') }} ZESCO Limited. All rights reserved.</div>
    </aside>

    <main class="auth-form-wrap">
        <div class="auth-card">
            <div class="auth-logo-mobile">
                <img src="{{ asset('assets-dashboard/dist/img/logo/ZESCO_removebg.png') }}" alt="ZESCO">
            </div>

            <h2>@yield('heading')</h2>
            <p class="subtitle">@yield('subheading')</p>

            @if (session('message'))
                <div class="auth-alert danger" role="alert">
                    <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                    <div>{{ session('message') }}</div>
                </div>
            @endif

            @if (session('status') || session('resent'))
                <div class="auth-alert success" role="status">
                    <i class="fas fa-check-circle" aria-hidden="true"></i>
                    <div>{{ session('status') ?? __('A fresh verification link has been sent to your email address.') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="auth-alert danger" role="alert">
                    <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                    <div>
                        <strong>{{ __('Please check the following:') }}</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @yield('content')
        </div>

        <div class="auth-copy">{{ config('app.name', 'Procurement Plan System') }}</div>
    </main>
</div>

<script>
    (function () {
        // Show / hide a password.
        document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
            button.addEventListener('click', function () {
                var input = document.getElementById(button.getAttribute('data-toggle-password'));
                var showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                button.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
                button.querySelector('i').className = showing ? 'fas fa-eye' : 'fas fa-eye-slash';
                input.focus();
            });
        });

        // One click only: show progress and ignore a second submit.
        document.querySelectorAll('form[data-auth-form]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (form.dataset.submitted) {
                    event.preventDefault();
                    return;
                }
                form.dataset.submitted = '1';
                var button = form.querySelector('button[type=submit]');
                if (button) {
                    button.disabled = true;
                    button.innerHTML = '<i class="fas fa-circle-notch auth-spin" aria-hidden="true"></i> ' +
                        (form.getAttribute('data-busy') || 'Please wait...');
                }
            });
        });

        // Back/forward cache can restore a page with a disabled button.
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    })();
</script>
@stack('custom-scripts')
</body>
</html>

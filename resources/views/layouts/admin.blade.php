@php
    $menu = config('menu');
    $isActive = fn ($i) => request()->routeIs(...(array) $i['match']) && collect($i['params'] ?? [])->every(fn ($v, $k) => (request()->route($k) ?? request()->query($k)) == $v) && (!isset($i['params']['billing_zone']) ? !request()->filled('billing_zone') : true);
    $ispName = config('isp.name');
    $themeJs = file_exists(public_path('tabler-theme.min.js'));
    $overdueCount = \Illuminate\Support\Facades\Cache::remember('overdue_invoice_count', 60, fn () =>
        \Illuminate\Support\Facades\DB::table('invoices')->whereIn('status', ['unpaid', 'partial'])
            ->where('due_date', '<', now()->toDateString())->count());
    $pendingFunds = \Illuminate\Support\Facades\Cache::remember('pending_fund_requests', 30, fn () => \Illuminate\Support\Facades\DB::table('fund_requests')->where('status', 'pending')->count());
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', 'Dashboard') - {{ $ispName }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('logo.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
  @stack('styles')
</head>
<body>
@if ($themeJs)
    <script src="{{ asset('tabler-theme.min.js') }}"></script>
@endif
<a href="#content" class="visually-hidden-focusable skip-link">Skip to main content</a>
<div class="page">
    <aside class="navbar navbar-vertical navbar-expand-lg navbar-folded-hover">
        <div class="container-fluid">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu" aria-controls="sidebar-menu" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <h1 class="navbar-brand navbar-brand-autodark">
                <a href="{{ route('dashboard') }}" aria-label="{{ $ispName }}" class="text-decoration-none">
                    <img src="{{ asset('logo.svg') }}" width="40" height="40" alt="{{ $ispName }}">
                </a>
            </h1>
            <nav class="collapse navbar-collapse" id="sidebar-menu" aria-label="Primary">
                <ul class="navbar-nav pt-lg-3">
                    @php $refActive = request()->routeIs('referrals.*'); @endphp
                    <li class="nav-item {{ $refActive ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('referrals.index') }}" @if($refActive) aria-current="page" @endif>
                            <span class="nav-link-icon d-md-none d-lg-inline-block"><x-icon name="gift" /></span>
                            <span class="nav-link-title">Referrals</span>
                        </a>
                    </li>
                    @foreach ($menu as $g)
                        @if (isset($g['route']))
                            @php $active = request()->routeIs(...(array) $g['match']); @endphp
                            <li class="nav-item {{ $active ? 'active' : '' }}">
                                <a class="nav-link" href="{{ route($g['route']) }}" @if($active) aria-current="page" @endif>
                                    <span class="nav-link-icon d-md-none d-lg-inline-block"><x-icon :name="$g['icon']" /></span>
                                    <span class="nav-link-title">{{ $g['label'] }}</span>
                                </a>
                            </li>
                        @else
                            @php $open = collect($g['items'])->contains($isActive); @endphp
                            <li class="nav-item dropdown {{ $open ? 'active' : '' }}">
                                <a class="nav-link dropdown-toggle {{ $open ? 'show' : '' }}" href="#menu-{{ $loop->index }}" data-bs-toggle="dropdown" data-bs-auto-close="false" role="button" aria-expanded="{{ $open ? 'true' : 'false' }}">
                                    <span class="nav-link-icon d-md-none d-lg-inline-block"><x-icon :name="$g['icon']" /></span>
                                    <span class="nav-link-title">{{ $g['label'] }}</span>
                                </a>
                                <div class="dropdown-menu {{ $open ? 'show' : '' }}">
                                    <div class="dropdown-menu-columns">
                                        <div class="dropdown-menu-column">
                                            @foreach ($g['items'] as $i)
                                                <a class="dropdown-item {{ $isActive($i) ? 'active' : '' }}" href="{{ route($i['route'], $i['params'] ?? []) }}">{{ $i['label'] }}</a>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </li>
                        @endif
                    @endforeach
                                    @php $refActive = request()->routeIs('referrals.*'); @endphp
                    <li class="nav-item {{ $refActive ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('referrals.index') }}" @if($refActive) aria-current="page" @endif>
                            <span class="nav-link-icon d-md-none d-lg-inline-block"><x-icon name="star" /></span>
                            <span class="nav-link-title">Referrals</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>

    <div class="page-wrapper">
        <header class="navbar navbar-expand-md d-print-none topbar" data-bs-theme="dark">
            <div class="container-xl">
                <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none me-3">
                    <img src="{{ asset('logo.svg') }}" width="38" height="38" alt="">
                    <span class="lh-1 text-white">
                        <span class="d-block fs-3 fw-bold">{{ config('isp.line1') }}</span>
                        <span class="d-block small" style="opacity:.8; letter-spacing:.5px">{{ config('isp.line2') }}</span>
                    </span>
                </a>
                <form method="GET" action="{{ route('customers.index') }}" class="flex-fill" style="max-width:320px;">
                    <div class="input-icon">
                        <span class="input-icon-addon"><x-icon name="search" /></span>
                        <input type="text" name="q" class="form-control rounded-pill" style="background:#fff;color:#1f2937;" placeholder="Search customer" aria-label="Search customer">
                    </div>
                </form>
                <div class="ms-auto d-flex align-items-center gap-3">
                    <a href="{{ route('tickets.create') }}" class="nav-link px-0 d-none d-lg-inline-flex align-items-center gap-1"><x-icon name="ticket" /> <span>Open support ticket</span></a>
                    <a href="{{ route('online.index') }}" class="nav-link px-0 d-none d-lg-inline-flex align-items-center gap-1">
                        <x-icon name="monitor" /> <span>Online client monitoring</span>
                    </a>
                    @if ($themeJs)
                        <a href="?theme=dark" class="nav-link px-0 hide-theme-dark" title="Dark mode" aria-label="Enable dark mode"><x-icon name="moon" /></a>
                        <a href="?theme=light" class="nav-link px-0 hide-theme-light" title="Light mode" aria-label="Enable light mode"><x-icon name="sun" /></a>
                    @endif
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link px-0 position-relative" data-bs-toggle="dropdown" aria-label="Notifications">
                            <x-icon name="bell" />
                            @if (($overdueCount + $pendingFunds) > 0)<span class="badge bg-red text-white ms-1">{{ $overdueCount + $pendingFunds }}</span>@endif
                        </a>
                        <div class="dropdown-menu dropdown-menu-end">
                            <a class="dropdown-item" href="{{ route('invoices.index', ['status' => 'unpaid']) }}">{{ $overdueCount }} overdue invoices</a>
                            <a class="dropdown-item" href="{{ route('fund-requests.index') }}">{{ $pendingFunds }} pending fund requests</a>
                        </div>
                    </div>
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link d-flex lh-1 text-reset p-0" data-bs-toggle="dropdown" aria-label="Open user menu">
                            <span class="avatar avatar-sm bg-white text-dark">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                            <div class="d-none d-xl-block ps-2">
                                <div>{{ auth()->user()->name }}</div>
                                <div class="mt-1 small" style="opacity:.7">Administrator</div>
                            </div>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="dropdown-item"><x-icon name="log-out" /> <span class="ms-2">Sign out</span></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col">
                        <div class="page-pretitle">@yield('pretitle', 'Admin panel')</div>
                        <h2 class="page-title">@yield('title', 'Dashboard')</h2>
                    </div>
                    <div class="col-auto ms-auto d-print-none">
                        <div class="btn-list">@yield('actions')</div>
                    </div>
                </div>
            </div>
        </div>
        <main class="page-body" id="content">
            <div class="container-xl">
                @if (session('success'))
                    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
                @endif
                @yield('content')
            </div>
        </main>
        <footer class="footer footer-transparent d-print-none">
            <div class="container-xl">
                <div class="text-secondary text-center">&copy; {{ date('Y') }} {{ $ispName }}. All rights reserved.</div>
            </div>
        </footer>
    </div>
</div>
    @stack('scripts')
</body>
</html>

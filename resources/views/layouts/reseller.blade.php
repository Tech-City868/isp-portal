@php
    $ispName = config('isp.name');
    $me = request()->attributes->get('reseller');
    $isImpersonating = (bool) session('impersonating_reseller') && auth()->check();
    $nav = [
        ['reseller.dashboard', 'reseller.dashboard', 'Dashboard', 'home'],
        ['reseller.clients', 'reseller.clients*', 'My clients', 'users'],
        ['reseller.fund', 'reseller.fund*', 'Add fund', 'credit-card'],
        ['reseller.ledger', 'reseller.ledger', 'Balance history', 'wallet'],
        ['reseller.billing', 'reseller.billing*', 'Billing', 'receipt'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', 'Reseller') - {{ $ispName }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('logo.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="page">
    <div class="page-wrapper">
        @if ($isImpersonating && $me)
            <div class="bg-warning text-dark py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom">
                <div class="small fw-bold">
                    Admin Impersonation Mode: You are viewing <u>{{ $me->name }}</u> ({{ $me->phone }}) as Admin ({{ auth()->user()->name }}).
                </div>
                <form method="POST" action="{{ route('reseller.leave-impersonate') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-dark">Back to Admin</button>
                </form>
            </div>
        @endif
        <header class="navbar navbar-expand-md d-print-none topbar" data-bs-theme="dark">
            <div class="container-xl">
                <a href="{{ route('reseller.dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none me-4">
                    <img src="{{ asset('logo.svg') }}" width="36" height="36" alt="">
                    <span class="lh-1 text-white">
                        <span class="d-block fs-3 fw-bold">{{ config('isp.line1') }}</span>
                        <span class="d-block small" style="opacity:.8">Reseller panel</span>
                    </span>
                </a>
                @if ($me)
                    <ul class="navbar-nav flex-row gap-3">
                        @foreach ($nav as $n)
                            <li class="nav-item {{ request()->routeIs($n[1]) ? 'active' : '' }}">
                                <a class="nav-link" href="{{ route($n[0]) }}">
                                    @if ($n[0] === 'reseller.billing')
                                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 21v-16a2 2 0 0 1 2 -2h10a2 2 0 0 1 2 2v16l-3 -2l-2 2l-2 -2l-2 2l-2 -2l-3 2" /><path d="M9 7h6" /><path d="M9 11h6" /><path d="M9 15h4" /></svg>
                                    @else
                                        <x-icon :name="$n[3]" />
                                    @endif
                                    <span class="ms-1 d-none d-sm-inline">{{ $n[2] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <div class="ms-auto d-flex align-items-center gap-3">
                        <span class="badge {{ $me->balance >= 0 ? 'bg-green' : 'bg-red' }} text-white fs-4 px-3">৳ {{ number_format($me->balance, 2) }}</span>
                        <span class="text-white d-none d-md-inline">{{ $me->name }}</span>
                        <form method="POST" action="{{ route('reseller.logout') }}">
                            @csrf
                            <button class="btn btn-outline-light btn-sm">Logout</button>
                        </form>
                    </div>
                @endif
            </div>
        </header>
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col"><h2 class="page-title">@yield('title', 'Dashboard')</h2></div>
                    <div class="col-auto ms-auto"><div class="btn-list">@yield('actions')</div></div>
                </div>
            </div>
        </div>
        <div class="page-body">
            <div class="container-xl">
                @if (session('success'))
                    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
                @endif
                @yield('content')
            </div>
        </div>
    </div>
</div>
</body>
</html>

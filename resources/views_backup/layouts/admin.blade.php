<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') - MyISP</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-800">
@php
    $on = 'px-3 py-2 rounded-lg bg-indigo-50 text-indigo-600 font-medium';
    $off = 'px-3 py-2 rounded-lg hover:bg-slate-50';
@endphp
<div class="flex min-h-screen">
    <aside class="hidden md:flex w-60 flex-col bg-white border-r border-slate-200 p-4">
        <div class="text-lg font-semibold text-indigo-600 mb-6 px-2">MyISP</div>
        <nav class="flex flex-col gap-1 text-sm">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? $on : $off }}">Dashboard</a>
            <a href="{{ route('customers.index') }}" class="{{ request()->routeIs('customers.*') ? $on : $off }}">Customers</a>
            <a href="{{ route('packages.index') }}" class="{{ request()->routeIs('packages.*') ? $on : $off }}">Packages</a>
            <a href="{{ route('invoices.index') }}" class="{{ request()->routeIs('invoices.*') ? $on : $off }}">Billing</a>
            <a href="{{ route('payments.index') }}" class="{{ request()->routeIs('payments.*') ? $on : $off }}">Payments</a>
            <a href="{{ route('sms.index') }}" class="{{ request()->routeIs('sms.*') ? $on : $off }}">SMS Log</a>
            <a href="{{ route('online.index') }}" class="{{ request()->routeIs('online.*') ? $on : $off }}">Online</a>
            <a href="{{ route('usage.index') }}" class="{{ request()->routeIs('usage.*') ? $on : $off }}">Usage</a>
            <span class="px-3 py-2 text-slate-400">Tickets (soon)</span>
            <span class="px-3 py-2 text-slate-400">MikroTik (soon)</span>
            <span class="px-3 py-2 text-slate-400">Reports (soon)</span>
        </nav>
    </aside>
    <div class="flex-1 min-w-0">
        <header class="bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="font-medium">@yield('title', 'Dashboard')</div>
                <nav class="md:hidden flex gap-3 text-sm text-indigo-600">
                    <a href="{{ route('dashboard') }}">Home</a>
                    <a href="{{ route('customers.index') }}">Customers</a>
                    <a href="{{ route('packages.index') }}">Packages</a>
                    <a href="{{ route('invoices.index') }}">Billing</a>
                    <a href="{{ route('payments.index') }}">Payments</a>
                </nav>
            </div>
            <div class="flex items-center gap-3 text-sm">
                <span class="hidden sm:inline">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-50">Logout</button>
                </form>
            </div>
        </header>
        <main class="p-4 md:p-6">
            @if (session('success'))
                <div class="mb-4 text-sm text-green-700 bg-green-50 border border-green-200 rounded-lg px-3 py-2">{{ session('success') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>

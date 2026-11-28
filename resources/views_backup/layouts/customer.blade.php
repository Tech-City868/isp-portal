<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'My Account') - MyISP</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-800">
<div class="max-w-3xl mx-auto p-4">
    <header class="flex items-center justify-between mb-4">
        <div class="text-lg font-semibold text-indigo-600">MyISP</div>
        @if (session('customer_id'))
            <form method="POST" action="{{ route('my.logout') }}">
                @csrf
                <button class="px-3 py-1.5 rounded-lg border border-slate-300 text-sm bg-white hover:bg-slate-50">Logout</button>
            </form>
        @endif
    </header>
    @if (session('success'))
        <div class="mb-4 text-sm text-green-700 bg-green-50 border border-green-200 rounded-lg px-3 py-2">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2">{{ session('error') }}</div>
    @endif
    @yield('content')
</div>
</body>
</html>

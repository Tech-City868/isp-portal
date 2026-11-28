<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Customer Login - MyISP</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
    <form method="POST" action="{{ route('my.login') }}" class="w-full max-w-sm bg-white rounded-2xl shadow-sm border border-slate-200 p-6 space-y-4">
        @csrf
        <div class="text-xl font-semibold text-indigo-600">MyISP</div>
        <div class="text-sm text-slate-500">Customer login</div>
        @if (session('success'))
            <div class="text-sm text-green-700 bg-green-50 rounded-lg px-3 py-2">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="text-sm text-red-600 bg-red-50 rounded-lg px-3 py-2">{{ $errors->first() }}</div>
        @endif
        <div>
            <label class="block text-sm mb-1">Phone ba PPPoE ID</label>
            <input name="login" value="{{ old('login') }}" required autofocus class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-400">
        </div>
        <div>
            <label class="block text-sm mb-1">Password</label>
            <input type="password" name="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-400">
        </div>
        <button class="w-full rounded-lg bg-indigo-600 text-white py-2 font-medium hover:bg-indigo-700">Login</button>
    </form>
</body>
</html>

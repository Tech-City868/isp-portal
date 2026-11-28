@extends('layouts.admin')
@section('title', 'Online users')
@section('content')
<div class="flex items-center justify-between mb-4">
    <div class="text-lg font-semibold">Online now: <span class="text-green-600">{{ number_format($online) }}</span></div>
    <a href="{{ route('online.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 text-sm bg-white">Refresh</a>
</div>
@if ($errors->has('disconnect'))
    <div class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2">{{ $errors->first('disconnect') }}</div>
@endif
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-slate-500 text-left">
            <tr><th class="px-4 py-2">Customer</th><th class="px-4 py-2">PPPoE ID</th><th class="px-4 py-2">IP</th><th class="px-4 py-2">Router</th><th class="px-4 py-2">Uptime</th><th class="px-4 py-2">Download</th><th class="px-4 py-2">Upload</th><th class="px-4 py-2"></th></tr>
        </thead>
        <tbody>
        @forelse ($sessions as $s)
            <tr class="border-t border-slate-100">
                <td class="px-4 py-2 font-medium">{{ $s->name ?? '-' }}</td>
                <td class="px-4 py-2">{{ $s->username }}</td>
                <td class="px-4 py-2">{{ $s->framedipaddress }}</td>
                <td class="px-4 py-2">{{ $s->nasipaddress }}</td>
                <td class="px-4 py-2">{{ \App\Services\Usage::duration($s->up_sec) }}</td>
                <td class="px-4 py-2">{{ \App\Services\Usage::bytes($s->acctoutputoctets) }}</td>
                <td class="px-4 py-2">{{ \App\Services\Usage::bytes($s->acctinputoctets) }}</td>
                <td class="px-4 py-2 text-right">
                    <form method="POST" action="{{ route('online.disconnect') }}" onsubmit="return confirm('{{ $s->username }} ke disconnect korbe?')">
                        @csrf
                        <input type="hidden" name="username" value="{{ $s->username }}">
                        <button class="text-red-600 hover:underline">Disconnect</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="px-4 py-6 text-slate-500">Ekhon kono online user nai (ba router ekhono RADIUS accounting pathacche na).</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $sessions->links() }}</div>
@endsection

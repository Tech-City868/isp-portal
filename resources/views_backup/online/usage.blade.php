@extends('layouts.admin')
@section('title', 'Usage')
@section('content')
<form method="GET" class="flex flex-wrap gap-2 mb-4">
    <input type="month" name="month" value="{{ $month }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
    <input name="q" value="{{ $q }}" placeholder="Name, phone, PPPoE ID" class="rounded-lg border border-slate-300 px-3 py-2 text-sm w-56">
    <button class="px-3 py-2 rounded-lg border border-slate-300 text-sm">Filter</button>
</form>
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-slate-500 text-left">
            <tr><th class="px-4 py-2">Customer</th><th class="px-4 py-2">PPPoE ID</th><th class="px-4 py-2">Download</th><th class="px-4 py-2">Upload</th><th class="px-4 py-2">Total</th><th class="px-4 py-2">Sessions</th></tr>
        </thead>
        <tbody>
        @forelse ($rows as $r)
            <tr class="border-t border-slate-100">
                <td class="px-4 py-2 font-medium">{{ $r->name ?? '-' }}</td>
                <td class="px-4 py-2">{{ $r->username }}</td>
                <td class="px-4 py-2">{{ \App\Services\Usage::bytes($r->down) }}</td>
                <td class="px-4 py-2">{{ \App\Services\Usage::bytes($r->up) }}</td>
                <td class="px-4 py-2 font-medium">{{ \App\Services\Usage::bytes($r->down + $r->up) }}</td>
                <td class="px-4 py-2">{{ $r->sessions }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-6 text-slate-500">Ei mashe kono usage data nai.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4 text-xs text-slate-500">Session je mashe shuru hoyeche, sei mashe dhora hoy.</div>
<div class="mt-2">{{ $rows->links() }}</div>
@endsection

@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Total customers</div>
        <div class="text-2xl font-semibold">{{ number_format($totalCustomers) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Online now (Active: {{ number_format($activeCustomers) }})</div>
        <div class="text-2xl font-semibold text-green-600">{{ number_format($onlineNow) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Collected (this month)</div>
        <div class="text-2xl font-semibold">৳ {{ number_format($collectedThisMonth) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Total due</div>
        <div class="text-2xl font-semibold text-red-600">৳ {{ number_format($totalDue) }}</div>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200">
    <div class="px-4 py-3 font-medium border-b border-slate-200">Recent payments</div>
    @forelse ($recentPayments as $p)
        <div class="flex justify-between px-4 py-3 text-sm border-b border-slate-100 last:border-0">
            <span>{{ $p->name }} <span class="text-slate-400">({{ $p->pppoe_username }})</span></span>
            <span class="text-green-600">৳ {{ number_format($p->amount) }} · {{ ucfirst($p->method) }}</span>
        </div>
    @empty
        <div class="px-4 py-6 text-sm text-slate-500">Ekhono kono payment nai.</div>
    @endforelse
</div>
@endsection

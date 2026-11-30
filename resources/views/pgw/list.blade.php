@extends('layouts.admin')
@section('pretitle', 'MAC reseller')
@section('title', $isClient ? 'Client PGW payments' : 'Client fund PGW payments')
@section('content')
@php $sb = ['completed' => 'bg-green-lt', 'failed' => 'bg-red-lt', 'cancelled' => 'bg-secondary-lt', 'check' => 'bg-orange-lt', 'processing' => 'bg-yellow-lt', 'initiated' => 'bg-yellow-lt']; @endphp
<div class="row g-2 mb-3">
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Completed" :value="'৳ ' . number_format($tiles['done'])" color="cyan" icon="wallet" caption="Sofol payment" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Transactions" :value="number_format($tiles['count'])" color="teal" icon="check-circle" caption="Completed" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Failed / cancelled" :value="number_format($tiles['failed'])" color="slate" icon="alert" caption="Hoyni" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Check dorkar" :value="number_format($tiles['check'])" color="orange" icon="refresh" caption="Taka kete thakte pare" /></div>
</div>
<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="row g-2">
            <div class="col-md-3"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ $isClient ? 'Client' : 'Reseller' }} / TrxID"></div>
            <div class="col-md-2"><select name="gateway" class="form-select"><option value="">All gateway</option><option value="bkash" @selected(request('gateway') === 'bkash')>bKash</option><option value="nagad" @selected(request('gateway') === 'nagad')>Nagad</option></select></div>
            <div class="col-md-2"><select name="status" class="form-select"><option value="">All status</option>@foreach (['completed', 'failed', 'cancelled', 'check', 'processing', 'initiated'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
            <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
            <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr><th>Date</th><th>{{ $isClient ? 'Client' : 'Reseller' }}</th>@if ($isClient)<th>Invoice</th>@endif<th>Gateway</th><th class="text-end">Amount</th><th>Status</th><th>TrxID</th><th>Settlement</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($r->created_at)->format('d M Y, h:i A') }}</td><td class="fw-bold">{{ $r->who }}</td>
                    @if ($isClient)<td>{{ $r->invoice_no ?: '-' }}</td>@endif
                    <td>{{ ucfirst($r->gateway) }}</td><td class="text-end">{{ number_format($r->amount, 2) }}</td>
                    <td><span class="badge {{ $sb[$r->status] ?? '' }}">{{ ucfirst($r->status) }}</span></td><td>{{ $r->trx_id ?: '-' }}</td>
                    <td>@if ($r->settled_at)<span class="badge bg-green-lt">Settled</span> <span class="text-secondary small">{{ $r->settlement_ref }}</span>@elseif ($r->status === 'completed')<span class="badge bg-yellow-lt">Unsettled</span>@else - @endif</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-4">Kono transaction nai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $rows->links() }}</div>
</div>
@endsection

@extends('layouts.admin')
@section('pretitle', 'MAC reseller')
@section('title', 'PGW transaction settlement')
@section('content')
<div class="row g-2 mb-3">
    <div class="col-6 col-lg-4"><x-tile size="sm" label="Unsettled" :value="'৳ ' . number_format($tiles['unsettled'])" color="orange" icon="alert" caption="Gateway theke ekhono paini" /></div>
    <div class="col-6 col-lg-4"><x-tile size="sm" label="Settled" :value="'৳ ' . number_format($tiles['settled'])" color="teal" icon="check-circle" caption="Milano hoyeche" /></div>
    <div class="col-12 col-lg-4"><x-tile size="sm" label="Gateway fee" :value="'৳ ' . number_format($tiles['fees'], 2)" color="red" icon="credit-card" caption="Settle e dhora fee" /></div>
</div>
<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="row g-2">
            <div class="col-md-2"><select name="state" class="form-select">@foreach (['unsettled' => 'Unsettled', 'settled' => 'Settled', 'all' => 'All'] as $k => $v)<option value="{{ $k }}" @selected($state === $k)>{{ $v }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="gateway" class="form-select"><option value="">All gateway</option><option value="bkash" @selected(request('gateway') === 'bkash')>bKash</option><option value="nagad" @selected(request('gateway') === 'nagad')>Nagad</option></select></div>
            <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
            <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>
    </div>
    <form method="POST" action="{{ route('pgw.settle') }}" id="settle-form">
        @csrf
        <div class="card-body border-bottom">
            @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
            <div class="row g-2 align-items-end">
                <div class="col-md-3"><label class="form-label">Settlement ref (statement er)</label><input name="ref" class="form-control" placeholder="Jemon bKash statement no"></div>
                <div class="col-md-2"><label class="form-label">Settlement date</label><input type="date" name="date" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="form-control"></div>
                <div class="col-md-2"><label class="form-label">Gateway fee (%)</label><input type="number" step="0.01" min="0" max="10" name="fee_percent" value="0" class="form-control"></div>
                <div class="col-auto"><button name="do" value="settle" class="btn btn-success">Mark settled</button> <button name="do" value="undo" class="btn btn-outline-secondary">Undo settlement</button></div>
            </div>
            <div class="text-secondary small mt-2">Row select kore (checkbox) Mark settled. Fee = amount × %. Statement er actual fee % diye daw.</div>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter table-compact">
                <thead><tr><th><input type="checkbox" class="form-check-input" id="st-all"></th><th>Date</th><th>Source</th><th>Name</th><th>Gateway</th><th>TrxID</th><th class="text-end">Amount</th><th>Settlement</th><th class="text-end">Fee</th></tr></thead>
                <tbody>
                @forelse ($rows as $r)
                    <tr>
                        <td><input type="checkbox" class="form-check-input st-check" name="items[]" value="{{ $r->src }}:{{ $r->id }}"></td>
                        <td>{{ \Illuminate\Support\Carbon::parse($r->at)->format('d M Y') }}</td>
                        <td>{{ $r->src === 'c' ? 'Client' : 'Reseller fund' }}</td><td class="fw-bold">{{ $r->who }}</td><td>{{ ucfirst($r->gateway) }}</td><td>{{ $r->trx_id ?: '-' }}</td>
                        <td class="text-end">{{ number_format($r->amount, 2) }}</td>
                        <td>@if ($r->settled_at)<span class="badge bg-green-lt">{{ \Illuminate\Support\Carbon::parse($r->settled_at)->format('d M') }}</span> {{ $r->settlement_ref }}@else<span class="badge bg-yellow-lt">Unsettled</span>@endif</td>
                        <td class="text-end">{{ $r->gateway_fee !== null ? number_format($r->gateway_fee, 2) : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-secondary py-4">Kono transaction nai.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </form>
    <div class="card-footer">{{ $rows->links() }}</div>
</div>
<script>
document.getElementById('st-all').addEventListener('change', function (e) { document.querySelectorAll('.st-check').forEach(function (c) { c.checked = e.target.checked; }); });
document.getElementById('settle-form').addEventListener('submit', function (e) {
    var n = 0; document.querySelectorAll('.st-check').forEach(function (c) { if (c.checked) n++; });
    if (!n) { e.preventDefault(); alert('Age transaction select koro.'); }
});
</script>
@endsection

@extends('layouts.admin')
@section('pretitle', 'Accounting')
@section('title', 'Daily account')
@section('content')
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="d-flex gap-2 align-items-end">
            <div><label class="form-label">Date</label><input type="date" name="date" value="{{ $date }}" class="form-control"></div>
            <button class="btn btn-outline-secondary">Show</button>
        </form>
    </div>
</div>
<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">{{ \Illuminate\Support\Carbon::parse($date)->format('d M Y') }}: method wise</h3></div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr><th>Method</th><th class="text-end">Opening</th><th class="text-end">Received</th><th class="text-end">Paid</th><th class="text-end">Closing</th></tr></thead>
            <tbody>
            @foreach ($rows as $m => $r)
                <tr><td>{{ ucfirst($m) }}</td><td class="text-end">{{ number_format($r['open'], 2) }}</td><td class="text-end text-green">{{ number_format($r['in'], 2) }}</td>
                    <td class="text-end text-red">{{ number_format($r['out'], 2) }}</td><td class="text-end fw-bold">{{ number_format($r['close'], 2) }}</td></tr>
            @endforeach
                <tr class="fw-bold"><td>Total</td><td class="text-end">{{ number_format($tot['open'], 2) }}</td><td class="text-end">{{ number_format($tot['in'], 2) }}</td>
                    <td class="text-end">{{ number_format($tot['out'], 2) }}</td><td class="text-end">{{ number_format($tot['close'], 2) }}</td></tr>
            </tbody>
        </table>
    </div>
</div>
<div class="card">
    <div class="card-header"><h3 class="card-title">Transactions</h3></div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr><th>Time</th><th>Source</th><th>Description</th><th>Method</th><th>Reference</th><th class="text-end">In</th><th class="text-end">Out</th></tr></thead>
            <tbody>
            @forelse ($moves as $r)
                <tr>
                    <td>{{ in_array($r['src'], ['Income', 'Expense'], true) ? '-' : $r['at']->format('h:i A') }}</td>
                    <td>{{ $r['src'] }}</td><td class="wrap">{{ $r['desc'] }}</td><td>{{ ucfirst($r['method']) }}</td><td>{{ $r['ref'] ?: '-' }}</td>
                    <td class="text-end text-green">{{ $r['in'] > 0 ? number_format($r['in'], 2) : '' }}</td>
                    <td class="text-end text-red">{{ $r['out'] > 0 ? number_format($r['out'], 2) : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-secondary py-4">Ei din e kono transaction nai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

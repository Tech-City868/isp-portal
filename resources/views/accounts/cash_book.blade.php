@extends('layouts.admin')
@section('pretitle', 'Accounting')
@section('title', 'Cash book')
@section('actions')
    <a href="{{ route('accounts.cash-book', array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn btn-navy"><x-icon name="file" /> Excel (CSV)</a>
@endsection
@section('content')
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3"><label class="form-label">Method</label>
                <select name="method" class="form-select">
                    <option value="all" @selected($method === null)>All methods</option>
                    @foreach (\App\Services\Accounting::METHODS as $m)<option value="{{ $m }}" @selected($method === $m)>{{ ucfirst($m) }}</option>@endforeach
                </select></div>
            <div class="col-md-3"><label class="form-label">From</label><input type="date" name="from" value="{{ $from }}" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">To</label><input type="date" name="to" value="{{ $to }}" class="form-control"></div>
            <div class="col-auto"><button class="btn btn-primary">Show</button></div>
        </form>
    </div>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr><th>Date</th><th>Source</th><th>Description</th><th>Method</th><th>Reference</th><th class="text-end">In</th><th class="text-end">Out</th><th class="text-end">Balance</th></tr></thead>
            <tbody>
                <tr class="fw-bold"><td colspan="7">Opening balance ({{ \Illuminate\Support\Carbon::parse($from)->format('d M Y') }} er age porjonto)</td><td class="text-end">{{ number_format($opening, 2) }}</td></tr>
            @forelse ($moves as $r)
                <tr>
                    <td>{{ $r['at']->format('d M Y') }}</td><td>{{ $r['src'] }}</td><td class="wrap">{{ $r['desc'] }}</td><td>{{ ucfirst($r['method']) }}</td><td>{{ $r['ref'] ?: '-' }}</td>
                    <td class="text-end text-green">{{ $r['in'] > 0 ? number_format($r['in'], 2) : '' }}</td>
                    <td class="text-end text-red">{{ $r['out'] > 0 ? number_format($r['out'], 2) : '' }}</td>
                    <td class="text-end">{{ number_format($r['bal'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-4">Ei range e kono transaction nai.</td></tr>
            @endforelse
                <tr class="fw-bold"><td colspan="5">Total / Closing</td><td class="text-end">{{ number_format($totIn, 2) }}</td><td class="text-end">{{ number_format($totOut, 2) }}</td><td class="text-end">{{ number_format($closing, 2) }}</td></tr>
            </tbody>
        </table>
    </div>
</div>
@endsection

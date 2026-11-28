@extends('layouts.admin')
@section('pretitle', 'Accounting')
@section('title', 'Profit & loss')
@section('content')
@php
    $chg = fn ($c, $p) => $p != 0 ? number_format(($c - $p) / abs($p) * 100, 1) . '%' : '-';
    $row = fn ($label, $c, $p, $bold = false) => compact('label', 'c', 'p', 'bold');
@endphp
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3"><label class="form-label">From</label><input type="date" name="from" value="{{ $from }}" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">To</label><input type="date" name="to" value="{{ $to }}" class="form-control"></div>
            <div class="col-auto"><button class="btn btn-primary">Show</button></div>
        </form>
        <div class="text-secondary small mt-2">Compare: age-r same-length period ({{ \Illuminate\Support\Carbon::parse($prevFrom)->format('d M') }} - {{ \Illuminate\Support\Carbon::parse($prevTo)->format('d M Y') }}). Reseller revenue = daily charge (fund na).</div>
    </div>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr><th>Item</th><th class="text-end">{{ \Illuminate\Support\Carbon::parse($from)->format('d M') }} - {{ \Illuminate\Support\Carbon::parse($to)->format('d M Y') }}</th><th class="text-end">Previous</th><th class="text-end">Change</th></tr></thead>
            <tbody>
                <tr class="fw-bold bg-azure-lt"><td colspan="4">Revenue</td></tr>
                <tr><td>Client bill collection</td><td class="text-end">{{ number_format($cur['bills'], 2) }}</td><td class="text-end">{{ number_format($prev['bills'], 2) }}</td><td class="text-end">{{ $chg($cur['bills'], $prev['bills']) }}</td></tr>
                <tr><td>Reseller billing (daily charge)</td><td class="text-end">{{ number_format($cur['reseller'], 2) }}</td><td class="text-end">{{ number_format($prev['reseller'], 2) }}</td><td class="text-end">{{ $chg($cur['reseller'], $prev['reseller']) }}</td></tr>
                @foreach ($incomeRows as $r)
                    <tr><td>{{ $r['label'] }}</td><td class="text-end">{{ number_format($r['cur'], 2) }}</td><td class="text-end">{{ number_format($r['prev'], 2) }}</td><td class="text-end">{{ $chg($r['cur'], $r['prev']) }}</td></tr>
                @endforeach
                <tr class="fw-bold"><td>Total revenue</td><td class="text-end">{{ number_format($cur['revenue'], 2) }}</td><td class="text-end">{{ number_format($prev['revenue'], 2) }}</td><td class="text-end">{{ $chg($cur['revenue'], $prev['revenue']) }}</td></tr>

                <tr class="fw-bold bg-red-lt"><td colspan="4">Expense</td></tr>
                @forelse ($expenseRows as $r)
                    <tr><td>{{ $r['label'] }}</td><td class="text-end">{{ number_format($r['cur'], 2) }}</td><td class="text-end">{{ number_format($r['prev'], 2) }}</td><td class="text-end">{{ $chg($r['cur'], $r['prev']) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="text-secondary">Kono expense nai.</td></tr>
                @endforelse
                <tr class="fw-bold"><td>Total expense</td><td class="text-end">{{ number_format($cur['expense'], 2) }}</td><td class="text-end">{{ number_format($prev['expense'], 2) }}</td><td class="text-end">{{ $chg($cur['expense'], $prev['expense']) }}</td></tr>

                <tr class="fw-bold {{ $cur['profit'] >= 0 ? 'bg-green-lt' : 'bg-red-lt' }}"><td>Net profit / (loss)</td><td class="text-end">{{ number_format($cur['profit'], 2) }}</td><td class="text-end">{{ number_format($prev['profit'], 2) }}</td><td class="text-end">{{ $chg($cur['profit'], $prev['profit']) }}</td></tr>
            </tbody>
        </table>
    </div>
</div>
@endsection

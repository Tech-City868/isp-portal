@extends('layouts.admin')
@section('pretitle', 'Accounting')
@section('title', 'Account balances')
@section('content')
<form method="POST" action="{{ route('accounts.openings') }}" class="card">
    @csrf
    <div class="card-header"><h3 class="card-title">Balance by method</h3></div>
    <div class="card-body border-bottom">
        @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
        <div class="text-secondary">
            <b>Opening</b> = portal e hisab shuru korar age-r balance. Ekbar boshiye dao (jemon hate koto cash ache, bKash/Nagad/bank e koto ache), tarpor auto hisab hobe.
            Balance = Opening + received (bill, reseller fund, income) - paid (expense).
        </div>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr><th>Method</th><th style="width:200px">Opening (৳)</th><th class="text-end">Received</th><th class="text-end">Paid</th><th class="text-end">Balance</th></tr></thead>
            <tbody>
            @foreach ($rows as $m => $r)
                <tr>
                    <td class="fw-bold">{{ ucfirst($m) }}</td>
                    <td><input type="number" step="0.01" name="openings[{{ $m }}]" value="{{ old("openings.$m", $r['open']) }}" class="form-control form-control-sm"></td>
                    <td class="text-end text-green">{{ number_format($r['in'], 2) }}</td>
                    <td class="text-end text-red">{{ number_format($r['out'], 2) }}</td>
                    <td class="text-end fw-bold {{ $r['bal'] < 0 ? 'text-red' : '' }}">{{ number_format($r['bal'], 2) }}</td>
                </tr>
            @endforeach
                <tr class="fw-bold"><td>Total</td><td>{{ number_format($tot['open'], 2) }}</td><td class="text-end">{{ number_format($tot['in'], 2) }}</td><td class="text-end">{{ number_format($tot['out'], 2) }}</td><td class="text-end">{{ number_format($tot['bal'], 2) }}</td></tr>
            </tbody>
        </table>
    </div>
    <div class="card-footer text-end"><button class="btn btn-primary">Save opening balance</button></div>
</form>
@endsection

@extends('layouts.admin')
@section('pretitle', 'MAC reseller')
@section('title', 'Funding history')
@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="row g-2">
            <div class="col-md-4"><input name="q" value="{{ $q }}" class="form-control" placeholder="Reseller, phone, TrxID"></div>
            <div class="col-md-3">
                <select name="method" class="form-select">
                    <option value="">All methods</option>
                    @foreach (['cash', 'bkash', 'nagad', 'rocket', 'bank', 'adjustment'] as $m)
                        <option value="{{ $m }}" @selected($method === $m)>{{ ucfirst($m) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
            <div class="col-auto ms-auto align-self-center"><b>Total ৳ {{ number_format($total, 2) }}</b></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Date</th><th>Reseller</th><th>Method</th><th>TrxID</th><th>By</th><th class="text-end">Amount</th></tr></thead>
            <tbody>
            @forelse ($rows as $t)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($t->created_at)->format('d M Y, h:i A') }}</td>
                    <td class="fw-bold"><a href="{{ route('resellers.show', $t->reseller_id) }}" class="text-reset">{{ $t->reseller_name }}</a></td>
                    <td>{{ ucfirst($t->method) }}</td>
                    <td>{{ $t->reference ?: '-' }}</td>
                    <td>{{ $t->created_by ?: '-' }}</td>
                    <td class="text-end text-green">+৳ {{ number_format($t->amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4">Kono funding nai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $rows->links() }}</div>
</div>
@endsection

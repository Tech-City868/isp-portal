@extends('layouts.admin')
@section('pretitle', 'MAC reseller')
@section('title', 'Fund ' . $i->invoice_no)
@section('actions')
    <a href="{{ route('fund-invoices.index') }}" class="btn">&larr; Back</a>
@endsection
@section('content')
@php $due = round($i->fund_amount - $i->discount - $i->paid_amount, 2); @endphp
<div class="card mb-3"><div class="card-body"><div class="datagrid">
    <div class="datagrid-item"><div class="datagrid-title">Reseller</div><div class="datagrid-content">{{ $i->reseller }} (balance ৳ {{ number_format($i->balance, 2) }})</div></div>
    <div class="datagrid-item"><div class="datagrid-title">Funding date</div><div class="datagrid-content">{{ \Illuminate\Support\Carbon::parse($i->funding_date)->format('d M Y') }} · {{ $i->given_by }}</div></div>
    <div class="datagrid-item"><div class="datagrid-title">Fund</div><div class="datagrid-content fw-bold">৳ {{ number_format($i->fund_amount, 2) }}</div></div>
    <div class="datagrid-item"><div class="datagrid-title">Discount</div><div class="datagrid-content">৳ {{ number_format($i->discount, 2) }}</div></div>
    <div class="datagrid-item"><div class="datagrid-title">Payment (net)</div><div class="datagrid-content text-green fw-bold">৳ {{ number_format($i->paid_amount - $i->refunded, 2) }}</div></div>
    <div class="datagrid-item"><div class="datagrid-title">Refunded</div><div class="datagrid-content">৳ {{ number_format($i->refunded, 2) }}</div></div>
    <div class="datagrid-item"><div class="datagrid-title">Due</div><div class="datagrid-content {{ $due > 0 ? 'text-red fw-bold' : '' }}">৳ {{ number_format($due, 2) }}</div></div>
    <div class="datagrid-item"><div class="datagrid-title">Remarks</div><div class="datagrid-content">{{ $i->remarks ?: '-' }}</div></div>
</div></div></div>
<div class="card"><div class="card-header"><h3 class="card-title">Payments / refunds</h3></div>
    <div class="table-responsive"><table class="table card-table table-vcenter table-compact">
        <thead><tr><th>Date</th><th>Type</th><th>Method</th><th>Reference</th><th>By</th><th>Note</th><th class="text-end">Amount</th></tr></thead>
        <tbody>
        @forelse ($payments as $p)
            <tr><td>{{ \Illuminate\Support\Carbon::parse($p->paid_date)->format('d M Y') }}</td>
                <td><span class="badge {{ $p->type === 'payment' ? 'bg-green-lt' : 'bg-orange-lt' }}">{{ ucfirst($p->type) }}</span></td>
                <td>{{ ucfirst($p->method) }}</td><td>{{ $p->reference ?: '-' }}</td><td>{{ $p->received_by }}</td><td>{{ $p->note ?: '-' }}</td><td class="text-end">{{ number_format($p->amount, 2) }}</td></tr>
        @empty
            <tr><td colspan="7" class="text-center text-secondary py-3">Kono payment nai (poro-purni due).</td></tr>
        @endforelse
        </tbody></table></div></div>
@endsection

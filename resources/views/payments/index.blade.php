@extends('layouts.admin')
@section('title', 'Payments')
@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="row g-2">
            <div class="col-md-5"><input name="q" value="{{ $q }}" class="form-control" placeholder="Name, phone, PPPoE ID, TrxID"></div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Search</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Date</th><th>Customer</th><th>Invoice</th><th>Method</th><th>TrxID</th><th>Received by</th><th class="text-end">Amount</th></tr></thead>
            <tbody>
            @forelse ($payments as $p)
                <tr>
                    <td>{{ $p->paid_at?->format('d M Y, h:i A') }}</td>
                    <td class="fw-bold">{{ $p->customer->name }} <span class="text-secondary fw-normal">({{ $p->customer->pppoe_username }})</span></td>
                    <td class="text-secondary">{{ $p->invoice->invoice_no ?? '-' }}</td>
                    <td>{{ ucfirst($p->method) }}</td>
                    <td>{{ $p->trx_id ?: '-' }}</td>
                    <td>{{ $p->received_by }}</td>
                    <td class="text-end text-green">৳ {{ number_format($p->amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-secondary py-4">Ekhono kono payment nai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $payments->links() }}</div>
</div>
@endsection

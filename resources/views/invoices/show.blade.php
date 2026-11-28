@extends('layouts.admin')
@section('title', 'Invoice ' . $invoice->invoice_no)
@section('actions')
    <a href="{{ route('invoices.index', ['month' => $invoice->billing_month]) }}" class="btn btn-outline-secondary btn-sm">&larr; Back</a>
@endsection
@section('content')
<div class="row row-cards">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-body">
                <h3 class="card-title">{{ $invoice->invoice_no }}</h3>
                <div class="datagrid">
                    <div class="datagrid-item"><div class="datagrid-title">Customer</div><div class="datagrid-content">{{ $invoice->customer->name }} ({{ $invoice->customer->pppoe_username }})</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Phone</div><div class="datagrid-content">{{ $invoice->customer->phone }}</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Package</div><div class="datagrid-content">{{ $invoice->customer->package->name ?? '-' }}</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Month</div><div class="datagrid-content">{{ $invoice->billing_month }}</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Due date</div><div class="datagrid-content">{{ $invoice->due_date->format('d M Y') }}</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Status</div><div class="datagrid-content">
                        @php $b = ['paid' => 'bg-green-lt', 'partial' => 'bg-yellow-lt', 'unpaid' => 'bg-red-lt'][$invoice->status]; @endphp
                        <span class="badge {{ $b }}">{{ ucfirst($invoice->status) }}</span></div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Amount</div><div class="datagrid-content fw-bold">৳ {{ number_format($invoice->amount) }}</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Paid</div><div class="datagrid-content text-green fw-bold">৳ {{ number_format($invoice->paid_amount) }}</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Due</div><div class="datagrid-content text-red fw-bold">৳ {{ number_format($invoice->due) }}</div></div>
                </div>
            </div>
            @if ($invoice->payments->count())
                <div class="card-header border-top"><h3 class="card-title">Payment history</h3></div>
                <div class="list-group list-group-flush">
                    @foreach ($invoice->payments as $p)
                        <div class="list-group-item d-flex justify-content-between">
                            <span>{{ $p->paid_at?->format('d M Y, h:i A') }} · {{ ucfirst($p->method) }} {{ $p->trx_id }}</span>
                            <span class="text-green">৳ {{ number_format($p->amount) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @if ($invoice->due > 0)
    <div class="col-lg-6">
        <form method="POST" action="{{ route('invoices.pay', $invoice) }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">Payment receive</h3></div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="mb-3"><label class="form-label">Amount (৳)</label>
                    <input type="number" step="0.01" name="amount" value="{{ old('amount', $invoice->due) }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Discount (৳, optional)</label>
                    <input type="number" step="0.01" min="0" name="discount" value="{{ old('discount') }}" class="form-control">
                    <input name="discount_reason" value="{{ old('discount_reason') }}" class="form-control mt-2" placeholder="Discount er karon (optional)" maxlength="200"></div>
                <div class="mb-3"><label class="form-label">Method</label>
                    <select name="method" class="form-select">
                        @foreach (['cash', 'bkash', 'nagad', 'rocket', 'card', 'bank'] as $m)
                            <option value="{{ $m }}" @selected(old('method') === $m)>{{ ucfirst($m) }}</option>
                        @endforeach
                    </select></div>
                <div class="mb-3"><label class="form-label">Transaction ID (bKash/Nagad hole)</label>
                    <input name="trx_id" value="{{ old('trx_id') }}" class="form-control"></div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Receive payment</button></div>
        </form>
    </div>
    @endif
</div>
@endsection

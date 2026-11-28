@extends('layouts.admin')
@section('pretitle', 'Purchase')
@section('title', 'Purchase ' . ($p->invoice_no ?: '#' . $p->id))
@section('actions')
    <a href="{{ route('purchases.index') }}" class="btn">&larr; Back</a>
@endsection
@section('content')
@php $due = round($p->total - $p->paid, 2); @endphp
<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-body">
                <div class="datagrid">
                    <div class="datagrid-item"><div class="datagrid-title">Supplier</div><div class="datagrid-content">{{ $p->supplier }}</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Date</div><div class="datagrid-content">{{ \Illuminate\Support\Carbon::parse($p->purchase_date)->format('d M Y') }}</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Total</div><div class="datagrid-content fw-bold">৳ {{ number_format($p->total, 2) }}</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Paid</div><div class="datagrid-content text-green fw-bold">৳ {{ number_format($p->paid, 2) }}</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Due</div><div class="datagrid-content text-red fw-bold">৳ {{ number_format($due, 2) }}</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Status</div><div class="datagrid-content">{{ ucfirst($p->status) }}</div></div>
                </div>
                @if ($p->note)<div class="mt-2 text-secondary">{{ $p->note }}</div>@endif
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter table-compact">
                    <thead><tr><th>Item</th><th class="text-end">Qty</th><th class="text-end">Unit price</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                    @foreach ($lines as $l)
                        <tr><td>{{ $l->name }}</td><td class="text-end">{{ (float) $l->qty }} {{ $l->unit }}</td><td class="text-end">{{ number_format($l->unit_price, 2) }}</td><td class="text-end">{{ number_format($l->amount, 2) }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h3 class="card-title">Payments</h3></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter table-compact">
                    <thead><tr><th>Date</th><th>Method</th><th>Reference</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                    @forelse ($payments as $x)
                        <tr><td>{{ \Illuminate\Support\Carbon::parse($x->paid_date)->format('d M Y') }}</td><td>{{ ucfirst($x->method) }}</td><td>{{ $x->reference ?: '-' }}</td><td class="text-end">{{ number_format($x->amount, 2) }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary py-3">Kono payment nai.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        @if ($due > 0)
            <form method="POST" action="{{ route('purchases.pay', $p->id) }}" class="card mb-3">
                @csrf
                <div class="card-header"><h3 class="card-title">Make payment</h3></div>
                <div class="card-body">
                    <div class="mb-2"><label class="form-label">Amount (৳)</label><input type="number" step="0.01" name="amount" value="{{ $due }}" class="form-control" required></div>
                    <div class="mb-2"><label class="form-label">Method</label>
                        <select name="method" class="form-select">@foreach (\App\Services\Accounting::METHODS as $m)<option value="{{ $m }}">{{ ucfirst($m) }}</option>@endforeach</select></div>
                    <div class="mb-2"><label class="form-label">Date</label><input type="date" name="paid_date" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="form-control"></div>
                    <div class="mb-2"><label class="form-label">Reference</label><input name="reference" class="form-control"></div>
                </div>
                <div class="card-footer text-end"><button class="btn btn-primary">Pay</button></div>
            </form>
        @endif
        @if ($p->paid == 0)
            <form method="POST" action="{{ route('purchases.destroy', $p->id) }}" onsubmit="return confirm('Purchase delete korbe? Stock kome jabe.')">@csrf @method('DELETE')<button class="btn btn-outline-danger w-100">Delete purchase</button></form>
        @endif
    </div>
</div>
@endsection

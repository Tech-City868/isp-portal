@extends('layouts.admin')
@section('pretitle', 'Purchase')
@section('title', 'Purchase list')
@section('actions')
    <a href="{{ route('purchases.create') }}" class="btn btn-primary"><x-icon name="plus" /> New purchase</a>
@endsection
@section('content')
<div class="row g-2 mb-3">
    <div class="col-6 col-lg-4"><x-tile size="sm" label="Purchase (range)" :value="'৳ ' . number_format($tiles['total'])" color="cyan" icon="shopping-cart" caption="Selected range" /></div>
    <div class="col-6 col-lg-4"><x-tile size="sm" label="Paid (range)" :value="'৳ ' . number_format($tiles['paid'])" color="teal" icon="wallet" caption="Supplier ke dewa" /></div>
    <div class="col-12 col-lg-4"><x-tile size="sm" label="Payable due" :value="'৳ ' . number_format($tiles['due'])" color="purple" icon="alert" caption="Shob supplier er baki" /></div>
</div>
<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="row g-2">
            <div class="col-md-3"><input type="date" name="from" value="{{ $from }}" class="form-control"></div>
            <div class="col-md-3"><input type="date" name="to" value="{{ $to }}" class="form-control"></div>
            <div class="col-md-3"><select name="supplier" class="form-select"><option value="">All supplier</option>
                @foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected((string) $supplier === (string) $s->id)>{{ $s->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="status" class="form-select"><option value="">All</option>
                @foreach (['unpaid', 'partial', 'paid'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr><th>Date</th><th>Invoice</th><th>Supplier</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Due</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                @php $due = round($r->total - $r->paid, 2); $bd = ['paid' => 'bg-green-lt', 'partial' => 'bg-yellow-lt', 'unpaid' => 'bg-red-lt'][$r->status] ?? ''; @endphp
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($r->purchase_date)->format('d M Y') }}</td><td>{{ $r->invoice_no ?: '#' . $r->id }}</td><td class="fw-bold">{{ $r->supplier }}</td>
                    <td class="text-end">{{ number_format($r->total, 2) }}</td><td class="text-end">{{ number_format($r->paid, 2) }}</td>
                    <td class="text-end {{ $due > 0 ? 'text-red' : '' }}">{{ number_format($due, 2) }}</td>
                    <td><span class="badge {{ $bd }}">{{ ucfirst($r->status) }}</span></td>
                    <td class="text-end"><a href="{{ route('purchases.show', $r->id) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-4">Kono purchase nai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $rows->links() }}</div>
</div>
@endsection

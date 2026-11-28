@extends('layouts.admin')
@section('pretitle', 'Inventory')
@section('title', 'Stock & sales')
@section('content')
@php $methods = \App\Services\Accounting::METHODS; $active = $rows->where('is_active', true); @endphp
<div class="row g-2 mb-3">
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Stock value" :value="'৳ ' . number_format($rows->sum('value'))" color="cyan" icon="package" caption="Average cost e" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Items" :value="number_format($rows->count())" color="teal" icon="package" caption="Total item" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Out of stock" :value="number_format($rows->where('stock', '<=', 0)->count())" color="red" icon="alert" caption="Stock sesh" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Sold units" :value="number_format($rows->sum('sold'))" color="purple" icon="shopping-cart" caption="Ekhon porjonto" /></div>
</div>
<div class="card mb-3">
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr><th>Item</th><th>Category</th><th class="text-end">Purchased</th><th class="text-end">Sold</th><th class="text-end">Issued</th><th class="text-end">Stock</th><th class="text-end">Avg cost</th><th class="text-end">Value</th><th class="text-end">Sale price</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td class="fw-bold">{{ $r->name }} @unless ($r->is_active)<span class="badge bg-secondary-lt">inactive</span>@endunless</td><td>{{ $r->cat ?: '-' }}</td>
                    <td class="text-end">{{ (float) $r->purchased }}</td><td class="text-end">{{ (float) $r->sold }}</td><td class="text-end">{{ (float) $r->issued }}</td>
                    <td class="text-end fw-bold {{ $r->stock <= 0 ? 'text-red' : '' }}">{{ (float) $r->stock }} {{ $r->unit }}</td>
                    <td class="text-end">{{ number_format($r->avg, 2) }}</td><td class="text-end">{{ number_format($r->value, 2) }}</td><td class="text-end">{{ number_format($r->sale_price, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-secondary py-4">Kono item nai. Inventory → Item e add koro, tarpor Purchase e kino.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="row row-cards">
    <div class="col-lg-6">
        <form method="POST" action="{{ route('inventory.sell') }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">Sell item (Product sales)</h3></div>
            <div class="card-body">
                @if ($errors->has('sell'))<div class="alert alert-danger" role="alert">{{ $errors->first('sell') }}</div>@elseif ($errors->any() && old('unit_price') !== null && ! old('issue_date'))<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
                <div class="row g-2">
                    <div class="col-12"><label class="form-label">Item</label>
                        <select name="item_id" class="form-select" required><option value="">Select</option>
                            @foreach ($active as $r)<option value="{{ $r->id }}" @selected(old('item_id') == $r->id)>{{ $r->name }} (stock {{ (float) $r->stock }}, ৳{{ number_format($r->sale_price) }})</option>@endforeach</select></div>
                    <div class="col-4"><label class="form-label">Qty</label><input type="number" step="0.01" min="0.01" name="qty" value="{{ old('qty') }}" class="form-control" required></div>
                    <div class="col-4"><label class="form-label">Unit price</label><input type="number" step="0.01" min="0" name="unit_price" value="{{ old('unit_price') }}" class="form-control" required></div>
                    <div class="col-4"><label class="form-label">Method</label>
                        <select name="method" class="form-select">@foreach ($methods as $m)<option value="{{ $m }}">{{ ucfirst($m) }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="form-label">Date</label><input type="date" name="sale_date" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="form-control"></div>
                    <div class="col-6"><label class="form-label">Client (optional)</label><input name="client" value="{{ old('client') }}" class="form-control" placeholder="PPPoE ID / code / phone"></div>
                    <div class="col-12"><label class="form-label">Note</label><input name="note" value="{{ old('note') }}" class="form-control"></div>
                </div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Sell</button></div>
        </form>
    </div>
    <div class="col-lg-6">
        <form method="POST" action="{{ route('inventory.issue') }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">Issue item (installation e use, free)</h3></div>
            <div class="card-body">
                @if ($errors->has('issue'))<div class="alert alert-danger" role="alert">{{ $errors->first('issue') }}</div>@endif
                <div class="row g-2">
                    <div class="col-12"><label class="form-label">Item</label>
                        <select name="item_id" class="form-select" required><option value="">Select</option>
                            @foreach ($active as $r)<option value="{{ $r->id }}">{{ $r->name }} (stock {{ (float) $r->stock }})</option>@endforeach</select></div>
                    <div class="col-4"><label class="form-label">Qty</label><input type="number" step="0.01" min="0.01" name="qty" class="form-control" required></div>
                    <div class="col-4"><label class="form-label">Date</label><input type="date" name="issue_date" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="form-control"></div>
                    <div class="col-4"><label class="form-label">Client</label><input name="client" class="form-control" placeholder="optional"></div>
                    <div class="col-12"><label class="form-label">Note</label><input name="note" class="form-control"></div>
                </div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Issue</button></div>
        </form>
    </div>
    <div class="col-lg-6"><div class="card">
        <div class="card-header"><h3 class="card-title">Recent sales</h3></div>
        <div class="table-responsive"><table class="table card-table table-vcenter table-compact">
            <thead><tr><th>Date</th><th>Item</th><th class="text-end">Qty</th><th class="text-end">Amount</th><th>Client</th></tr></thead>
            <tbody>
            @forelse ($sales as $s)
                <tr><td>{{ \Illuminate\Support\Carbon::parse($s->sale_date)->format('d M') }}</td><td>{{ $s->item }}</td><td class="text-end">{{ (float) $s->qty }}</td><td class="text-end">{{ number_format($s->amount, 2) }}</td><td>{{ $s->client ?: '-' }}</td></tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-3">Kono sale nai.</td></tr>
            @endforelse
            </tbody></table></div>
    </div></div>
    <div class="col-lg-6"><div class="card">
        <div class="card-header"><h3 class="card-title">Recent issues</h3></div>
        <div class="table-responsive"><table class="table card-table table-vcenter table-compact">
            <thead><tr><th>Date</th><th>Item</th><th class="text-end">Qty</th><th>Client</th><th>Note</th></tr></thead>
            <tbody>
            @forelse ($issues as $s)
                <tr><td>{{ \Illuminate\Support\Carbon::parse($s->issue_date)->format('d M') }}</td><td>{{ $s->item }}</td><td class="text-end">{{ (float) $s->qty }}</td><td>{{ $s->client ?: '-' }}</td><td class="wrap">{{ $s->note ?: '-' }}</td></tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-3">Kono issue nai.</td></tr>
            @endforelse
            </tbody></table></div>
    </div></div>
</div>
@endsection

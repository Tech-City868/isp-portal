@extends('layouts.admin')
@section('pretitle', 'Accounting')
@section('title', 'Daily ' . strtolower($cfg['label']))
@section('actions')
    <a href="{{ route('accounts.history', $kind) }}" class="btn btn-navy">{{ $cfg['label'] }} history</a>
@endsection
@section('content')
@php $dc = $cfg['date']; @endphp
<div class="row row-cards">
    <div class="col-lg-4">
        <form method="POST" action="{{ route('accounts.entries.store', $kind) }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">Add {{ strtolower($cfg['label']) }}</h3></div>
            <div class="card-body">
                @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
                <div class="mb-3"><label class="form-label">Date</label>
                    <input type="date" name="date" value="{{ old('date', $date) }}" max="{{ today()->toDateString() }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Category</label>
                    <select name="category_id" class="form-select"><option value="">-</option>
                        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id') == $c->id)>{{ $c->name }}</option>@endforeach
                    </select></div>
                @if ($kind === 'income')
                    <div class="mb-3"><label class="form-label">Type</label>
                        <select name="type" class="form-select">
                            @foreach (['service' => 'Service sales (installation etc.)', 'product' => 'Product sales', 'other' => 'Other income'] as $k => $v)
                                <option value="{{ $k }}" @selected(old('type', 'other') === $k)>{{ $v }}</option>
                            @endforeach
                        </select></div>
                @endif
                <div class="mb-3"><label class="form-label">Amount (৳)</label>
                    <input type="number" step="0.01" name="amount" value="{{ old('amount') }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Method</label>
                    <select name="method" class="form-select">
                        @foreach (\App\Services\Accounting::METHODS as $m)<option value="{{ $m }}" @selected(old('method', 'cash') === $m)>{{ ucfirst($m) }}</option>@endforeach
                    </select></div>
                @if ($kind === 'income')
                    <div class="mb-3"><label class="form-label">Client (optional: PPPoE ID / code / phone)</label>
                        <input name="client" value="{{ old('client') }}" class="form-control"></div>
                @else
                    <div class="mb-3"><label class="form-label">Paid to</label>
                        <input name="paid_to" value="{{ old('paid_to') }}" class="form-control"></div>
                @endif
                <div class="mb-3"><label class="form-label">TrxID / Voucher (optional)</label>
                    <input name="reference" value="{{ old('reference') }}" class="form-control"></div>
                <div class="mb-3"><label class="form-label">Note (optional)</label>
                    <input name="note" value="{{ old('note') }}" class="form-control"></div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Save</button></div>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ \Illuminate\Support\Carbon::parse($date)->format('d M Y') }}</h3>
                <div class="card-actions">
                    <form method="GET" class="d-flex gap-2"><input type="date" name="date" value="{{ $date }}" class="form-control form-control-sm"><button class="btn btn-sm btn-outline-secondary">Show</button></form>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter table-compact">
                    <thead><tr><th>Category</th>@if ($kind === 'income')<th>Type</th>@else<th>Paid to</th>@endif<th>Method</th><th>Reference</th><th>Note</th><th class="text-end">Amount</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <td>{{ $r->category->name ?? '-' }}</td>
                            <td>{{ $kind === 'income' ? ucfirst($r->type) : ($r->paid_to ?: '-') }}</td>
                            <td>{{ ucfirst($r->method) }}</td>
                            <td>{{ $r->reference ?: '-' }}</td>
                            <td class="wrap">{{ $r->note ?: '-' }}</td>
                            <td class="text-end fw-bold">{{ number_format($r->amount, 2) }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('accounts.entries.destroy', [$kind, $r->id]) }}" onsubmit="return confirm('Entry delete korbe?')">
                                    @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-4">Ei din e kono entry nai.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer text-end"><b>Total: ৳ {{ number_format($rows->sum('amount'), 2) }}</b></div>
        </div>
    </div>
</div>
@endsection

@extends('layouts.admin')
@section('pretitle', 'MAC reseller')
@section('title', $reseller->name)
@section('actions')
    <a href="{{ route('resellers.tariff', $reseller) }}" class="btn btn-primary">Tariff config</a>
    <a href="{{ route('reseller-clients.index', ['reseller' => $reseller->id]) }}" class="btn btn-outline-primary">Users</a>
    <a href="{{ route('resellers.edit', $reseller) }}" class="btn btn-outline-secondary">Edit</a>
    <a href="{{ route('resellers.index') }}" class="btn">&larr; Back</a>
@endsection
@section('content')
<div class="row row-cards">
    <div class="col-lg-5">
        <div class="card mb-3"><div class="card-body">
            <div class="subheader">Balance</div>
            <div class="display-6 fw-bold mb-3 {{ $reseller->balance >= 0 ? 'text-green' : 'text-red' }}">৳ {{ number_format($reseller->balance, 2) }}</div>
            <div class="datagrid">
                <div class="datagrid-item"><div class="datagrid-title">Daily charge</div><div class="datagrid-content">৳ {{ number_format($dailyTotal, 2) }}</div></div>
                <div class="datagrid-item"><div class="datagrid-title">Balance lasts</div><div class="datagrid-content">{{ $daysLeft === null ? '-' : $daysLeft . ' day' }}</div></div>
                <div class="datagrid-item"><div class="datagrid-title">Users</div><div class="datagrid-content">{{ $counts->total }} (active {{ $counts->active }}, suspended {{ $counts->suspended }})</div></div>
                <div class="datagrid-item"><div class="datagrid-title">Blocked (low balance)</div><div class="datagrid-content">{{ $counts->blocked }}</div></div>
                <div class="datagrid-item"><div class="datagrid-title">Phone</div><div class="datagrid-content">{{ $reseller->phone }}</div></div>
                <div class="datagrid-item"><div class="datagrid-title">Status</div><div class="datagrid-content"><span class="badge {{ $reseller->status === 'active' ? 'bg-green-lt' : 'bg-red-lt' }}">{{ ucfirst($reseller->status) }}</span></div></div>
                <div class="datagrid-item"><div class="datagrid-title">Portal login</div><div class="datagrid-content">{{ $reseller->password ? 'Password set ache' : 'Password ekhono nai' }}</div></div>
            </div>
        </div></div>

        <form method="POST" action="{{ route('resellers.portal-password', $reseller) }}" class="card"
              onsubmit="return confirm('Notun portal password toiri hobe, purono ta kaj korbe na. Continue?')">
            @csrf
            <div class="card-body d-flex align-items-center justify-content-between gap-3">
                <div>
                    <div class="fw-bold">Reseller panel login</div>
                    <div class="text-secondary small">Login: phone + password. URL: <code>/reseller/login</code></div>
                </div>
                <button class="btn btn-outline-secondary">Generate password</button>
            </div>
        </form>
    </div>

    <div class="col-lg-7">
        <form method="POST" action="{{ route('resellers.fund', $reseller) }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">Fund add / deduct</h3></div>
            <div class="card-body">
                @if ($errors->has('fund'))
                    <div class="alert alert-danger" role="alert">{{ $errors->first('fund') }}</div>
                @elseif ($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Type</label>
                        <select name="type" class="form-select">
                            <option value="credit" @selected(old('type', 'credit') === 'credit')>Add fund (+)</option>
                            <option value="debit" @selected(old('type') === 'debit')>Deduct (-)</option>
                        </select></div>
                    <div class="col-md-4"><label class="form-label">Amount (৳)</label>
                        <input type="number" step="0.01" name="amount" value="{{ old('amount') }}" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label">Method</label>
                        <select name="method" class="form-select">
                            @foreach (['cash', 'bkash', 'nagad', 'rocket', 'bank', 'adjustment'] as $m)
                                <option value="{{ $m }}" @selected(old('method', 'cash') === $m)>{{ ucfirst($m) }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-6"><label class="form-label">TrxID / Reference (optional)</label>
                        <input name="reference" value="{{ old('reference') }}" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Note (optional)</label>
                        <input name="note" value="{{ old('note') }}" class="form-control"></div>
                </div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Submit</button></div>
        </form>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Balance ledger</h3></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Date</th><th>Type</th><th>Method</th><th>Reference</th><th>Note</th><th>By</th><th class="text-end">Amount</th><th class="text-end">Balance</th></tr></thead>
                    <tbody>
                    @forelse ($txns as $t)
                        <tr>
                            <td>{{ $t->created_at->format('d M Y, h:i A') }}</td>
                            <td><span class="badge {{ $t->type === 'credit' ? 'bg-green-lt' : 'bg-red-lt' }}">{{ $t->type === 'credit' ? 'Credit' : 'Debit' }}</span></td>
                            <td>{{ ucfirst($t->method) }}</td>
                            <td>{{ $t->reference ?: '-' }}</td>
                            <td class="wrap">{{ $t->note ?: '-' }}</td>
                            <td>{{ $t->created_by ?: '-' }}</td>
                            <td class="text-end {{ $t->type === 'credit' ? 'text-green' : 'text-red' }}">{{ $t->type === 'credit' ? '+' : '-' }}৳ {{ number_format($t->amount, 2) }}</td>
                            <td class="text-end fw-bold {{ $t->balance_after < 0 ? 'text-red' : '' }}">৳ {{ number_format($t->balance_after, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-secondary py-4">Ekhono kono lenden nai.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">{{ $txns->links() }}</div>
        </div>
    </div>
</div>
@endsection

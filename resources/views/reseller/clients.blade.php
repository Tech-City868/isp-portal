@extends('layouts.reseller')
@section('title', 'My clients')
@section('actions')
    <a href="{{ route('reseller.clients.export', request()->query()) }}" class="btn btn-outline-secondary">Export CSV</a>
    <a href="{{ route('reseller.clients.create') }}" class="btn btn-primary"><x-icon name="plus" /> Add client</a>
@endsection
@section('content')
<div class="card mb-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h3 class="card-title mb-0">Bulk client import (CSV)</h3>
        <a href="{{ route('reseller.clients.import-sample') }}" class="btn btn-sm btn-outline-primary">Download Sample CSV</a>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('reseller.clients.import') }}" enctype="multipart/form-data" class="row g-2 align-items-center">
            @csrf
            <div class="col-md-6">
                <input type="file" name="csv_file" accept=".csv,.txt" class="form-control" required>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-success">Import Clients</button>
            </div>
            <div class="col-12">
                <div class="text-secondary small">
                    Columns: <code>name, phone, pppoe_username, pppoe_password, package_id, expiry_date, address</code>. Package অবশ্যই আপনার Tariff-এ থাকতে হবে এবং ব্যালেন্সে প্রথম দিনের চার্জ থাকতে হবে।
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="row g-2">
            <div class="col-md-5"><input name="q" value="{{ $q }}" class="form-control" placeholder="Name, phone, PPPoE ID"></div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All status</option>
                    @foreach (['active', 'suspended', 'disconnected'] as $s)
                        <option value="{{ $s }}" @selected($status === $s)>{{ $s === 'disconnected' ? 'Left' : ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Search</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Name</th><th>Phone</th><th>PPPoE ID</th><th>Package</th><th>Daily charge</th><th>Expiry</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            @forelse ($clients as $c)
                @php $rate = $rates[$c->package_id] ?? null; @endphp
                <tr>
                    <td class="fw-bold">{{ $c->name }}</td>
                    <td>{{ $c->phone }}</td>
                    <td>{{ $c->pppoe_username }}</td>
                    <td>{{ $c->package->name ?? '-' }}</td>
                    <td>{{ $rate !== null ? '৳ ' . number_format($rate / now()->daysInMonth, 2) : '-' }}</td>
                    <td>@if ($c->expiry_date)<span class="{{ $c->expiry_date->isPast() && $c->status === 'active' ? 'text-red fw-bold' : '' }}">{{ $c->expiry_date->format('d M Y') }}</span>@else - @endif</td>
                    <td>
                        @php $b = ['active' => 'bg-green-lt', 'suspended' => 'bg-red-lt', 'disconnected' => 'bg-secondary-lt'][$c->status] ?? 'bg-secondary-lt'; @endphp
                        <span class="badge {{ $b }}">{{ $c->status === 'disconnected' ? 'Left' : ucfirst($c->status) }}</span>
                        @if ($c->suspend_reason === 'expired')<span class="badge bg-orange-lt">Expired</span>@endif
                        @if ($c->reseller_blocked)<span class="badge bg-orange-lt">Low balance</span>@endif
                    </td>
                    <td class="text-end">
                        @if ($c->status !== 'disconnected')
                            <a href="{{ route('reseller.clients.edit', $c) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="POST" action="{{ route('reseller.clients.toggle', $c) }}" class="d-inline">
                                @csrf
                                <button class="btn btn-sm {{ $c->status === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $c->status === 'active' ? 'Suspend' : 'Activate' }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-4">Ekhono kono client nai. "Add client" chapo.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $clients->links() }}</div>
</div>
@endsection

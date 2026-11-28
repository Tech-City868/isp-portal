@extends('layouts.admin')
@section('pretitle', 'MAC reseller')
@section('title', 'Reseller clients')
@section('actions')
    <a href="{{ route('customers.create') }}" class="btn btn-primary"><x-icon name="plus" /> New client</a>
@endsection
@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="row g-2">
            <div class="col-md-4"><input name="q" value="{{ $q }}" class="form-control" placeholder="Name, phone, PPPoE ID"></div>
            <div class="col-md-3">
                <select name="reseller" class="form-select">
                    <option value="">All resellers</option>
                    @foreach ($resellers as $r)
                        <option value="{{ $r->id }}" @selected((string) $reseller === (string) $r->id)>{{ $r->name }}</option>
                    @endforeach
                </select>
            </div>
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
            <thead><tr><th>Code</th><th>Name</th><th>Phone</th><th>PPPoE ID</th><th>Package</th><th>Reseller</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            @forelse ($clients as $c)
                <tr>
                    <td class="text-secondary">{{ $c->customer_code }}</td>
                    <td class="fw-bold">{{ $c->name }}</td>
                    <td>{{ $c->phone }}</td>
                    <td>{{ $c->pppoe_username }}</td>
                    <td>{{ $c->package->name ?? '-' }}</td>
                    <td><a href="{{ route('resellers.show', $c->reseller_id) }}" class="text-reset">{{ $c->reseller->name ?? '-' }}</a></td>
                    <td>
                        @php $b = ['active' => 'bg-green-lt', 'suspended' => 'bg-red-lt', 'disconnected' => 'bg-secondary-lt'][$c->status] ?? 'bg-secondary-lt'; @endphp
                        <span class="badge {{ $b }}">{{ $c->status === 'disconnected' ? 'Left' : ucfirst($c->status) }}</span>
                        @if ($c->suspend_reason === 'expired')<span class="badge bg-orange-lt">Expired</span>@endif
                        @if ($c->reseller_blocked)<span class="badge bg-orange-lt">Low balance</span>@endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('customers.edit', $c) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                        <form method="POST" action="{{ route('customers.toggle', $c) }}" class="d-inline">
                            @csrf
                            <button class="btn btn-sm {{ $c->status === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $c->status === 'active' ? 'Suspend' : 'Activate' }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-4">Kono reseller client nai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $clients->links() }}</div>
</div>
@endsection

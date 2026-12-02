@extends('layouts.admin')
@section('pretitle', 'MAC reseller')
@section('title', 'Resellers')
@section('actions')
    <a href="{{ route('resellers.create') }}" class="btn btn-primary"><x-icon name="plus" /> Add reseller</a>
@endsection
@section('content')
<div class="row row-cards mb-3">
    <div class="col-sm-6 col-lg-3"><div class="card"><div class="card-body">
        <div class="subheader">Total resellers</div>
        <div class="h1 mb-0">{{ number_format($resellers->total()) }}</div>
    </div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="card"><div class="card-body">
        <div class="subheader">Total reseller balance</div>
        <div class="h1 mb-0">৳ {{ number_format($totalBalance) }}</div>
    </div></div></div>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Name</th><th>Phone</th><th>Router</th><th>Users</th><th>Balance</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            @forelse ($resellers as $r)
                <tr>
                    <td class="fw-bold">{{ $r->name }}</td>
                    <td>{{ $r->phone }}</td>
                    <td><span class="text-secondary">{{ $r->router_name }}</span></td>
                    <td><a href="{{ route('reseller-clients.index', ['reseller' => $r->id]) }}" class="text-reset">{{ number_format($r->customers_count) }}</a></td>
                    <td class="{{ $r->balance >= 0 ? 'text-green' : 'text-red' }} fw-bold">৳ {{ number_format($r->balance, 2) }}</td>
                    <td><span class="badge {{ $r->status === 'active' ? 'bg-green-lt' : 'bg-red-lt' }}">{{ ucfirst($r->status) }}</span></td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1 flex-wrap justify-content-end">
                            <a href="{{ route('resellers.show', $r) }}" class="btn btn-sm btn-outline-primary">Open</a>
                            <a href="{{ route('resellers.tariff', $r) }}" class="btn btn-sm btn-outline-secondary">Tariff</a>
                            <a href="{{ route('resellers.edit', $r) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <form method="POST" action="{{ route('resellers.toggle', $r) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $r->status === 'active' ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                    {{ $r->status === 'active' ? 'Disable' : 'Enable' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('resellers.impersonate', $r) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-info">Login</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-secondary py-4">Ekhono kono reseller nai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $resellers->links() }}</div>
</div>
@endsection

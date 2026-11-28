@extends('layouts.admin')
@section('pretitle', 'Client')
@section('title', 'Left client')
@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="row g-2">
            <div class="col-md-3"><input name="q" value="{{ $q }}" class="form-control" placeholder="Name, phone, PPPoE ID"></div>
            <div class="col-md-2">
                <select name="type" class="form-select">
                    <option value="">Direct + reseller</option>
                    <option value="direct" @selected($type === 'direct')>Direct</option>
                    <option value="reseller" @selected($type === 'reseller')>Reseller</option>
                </select>
            </div>
            <div class="col-md-2"><input type="date" name="from" value="{{ $from }}" class="form-control" title="Left from"></div>
            <div class="col-md-2"><input type="date" name="to" value="{{ $to }}" class="form-control" title="Left to"></div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Code</th><th>Name</th><th>Phone</th><th>PPPoE ID</th><th>Package</th><th>Reseller</th><th>Left date</th><th>Reason</th><th class="text-end">Rejoin</th></tr></thead>
            <tbody>
            @forelse ($clients as $c)
                <tr>
                    <td class="text-secondary">{{ $c->customer_code }}</td>
                    <td class="fw-bold">{{ $c->name }}</td>
                    <td>{{ $c->phone }}</td>
                    <td>{{ $c->pppoe_username }}</td>
                    <td>{{ $c->package->name ?? '-' }}</td>
                    <td>{{ $c->reseller->name ?? 'Direct' }}</td>
                    <td>{{ $c->left_at ? $c->left_at->format('d M Y') : '-' }}</td>
                    <td class="wrap">{{ $c->left_reason ?: '-' }}</td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('left-clients.rejoin', $c) }}" class="d-inline-flex gap-1" onsubmit="return confirm('{{ $c->name }} ke rejoin korbe?')">
                            @csrf
                            <input type="date" name="expiry_date" class="form-control form-control-sm" style="width:150px" title="Notun expiry date (optional)">
                            <button class="btn btn-sm btn-success">Rejoin</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-secondary py-4">Kono left client nai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center">
        <span class="text-secondary small">Mot {{ number_format($clients->total()) }} left client. Left kora: Client list e select kore "Mark as left client".</span>
        {{ $clients->links() }}
    </div>
</div>
@endsection

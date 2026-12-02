@extends('layouts.reseller')
@section('title', 'Billing List')
@section('actions')
    <a href="{{ route('reseller.billing.export', request()->query()) }}" class="btn btn-outline-primary"><x-icon name="download" /> Export CSV</a>
@endsection
@section('content')
@if (session('success'))
    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
@endif

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('reseller.billing', ['filter' => 'paid', 'q' => $q]) }}" class="text-decoration-none">
            <x-tile label="Paid Client" :value="number_format($paidClientCount)" color="cyan" icon="users" caption="All over paid client" />
        </a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('reseller.billing', ['filter' => 'due', 'q' => $q]) }}" class="text-decoration-none">
            <x-tile label="Due Client" :value="number_format($dueClientCount)" color="teal" icon="user-x" caption="All over due client" />
        </a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-tile label="Paid Amount" :value="'৳ ' . number_format($paidAmount, 2)" color="purple" icon="wallet" caption="All over paid amount" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-tile label="Due Amount" :value="'৳ ' . number_format($dueAmount, 2)" color="slate" icon="alert-circle" caption="All over due amount" />
    </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            @foreach (['all' => 'All', 'due' => 'Due', 'paid' => 'Paid', 'expired' => 'Expired'] as $k => $lbl)
                <a href="{{ route('reseller.billing', ['filter' => $k, 'q' => $q, 'per_page' => $perPage]) }}"
                   class="btn btn-sm {{ $filter === $k ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $lbl }}</a>
            @endforeach
        </div>
        <form method="GET" action="{{ route('reseller.billing') }}" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="hidden" name="filter" value="{{ $filter }}">
            <select name="per_page" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                @foreach ([15, 25, 50, 100] as $pp)
                    <option value="{{ $pp }}" @selected($perPage === $pp)>Show {{ $pp }}</option>
                @endforeach
            </select>
            <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm w-auto" placeholder="Search code, PPPoE, phone...">
            <button class="btn btn-sm btn-primary">Search</button>
            @if ($q !== '' || $filter !== 'all')
                <a href="{{ route('reseller.billing') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead>
                <tr>
                    <th>Code / Live</th>
                    <th>ID / Client</th>
                    <th>Mobile</th>
                    <th>Package</th>
                    <th>Ex. Date</th>
                    <th class="text-end">M. Bill</th>
                    <th class="text-end">Due</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($clients as $c)
                @php
                    $bill = (float) ($ratesMap[$c->package_id] ?? ($c->monthly_bill ?? 0));
                    $isDue = ($c->status === 'suspended') || ($c->expiry_date && $c->expiry_date->toDateString() < $today);
                    $dueVal = $isDue ? $bill : 0.0;
                    $isOnline = $c->pppoe_username && isset($onlineUsernames[$c->pppoe_username]);
                    $isLightOn = ($c->status === 'active') || $isOnline;
                @endphp
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-bold">{{ $c->customer_code ?: ('C-' . $c->id) }}</span>
                            <form method="POST" action="{{ route('reseller.billing.refresh', $c) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-ghost-secondary p-1" title="Refresh status">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M20 11a8.1 8.1 0 0 0 -15.5 -2m-.5 -4v4h4" /><path d="M4 13a8.1 8.1 0 0 0 15.5 2m.5 4v-4h-4" /></svg>
                                </button>
                            </form>
                            <span class="d-inline-block rounded-circle {{ $isLightOn ? 'bg-success' : 'bg-secondary' }}"
                                  style="width: 10px; height: 10px;"
                                  title="{{ $isOnline ? 'Online' : ($c->status === 'active' ? 'Active' : 'Inactive') }}"></span>
                        </div>
                    </td>
                    <td>
                        <div class="fw-bold">{{ $c->pppoe_username ?: '-' }}</div>
                        <div class="text-secondary small">{{ $c->name }}</div>
                    </td>
                    <td>{{ $c->phone ?: '-' }}</td>
                    <td>{{ optional($c->package)->name ?? '-' }}</td>
                    <td>{{ $c->expiry_date ? $c->expiry_date->format('d M Y') : '-' }}</td>
                    <td class="text-end">৳ {{ number_format($bill, 2) }}</td>
                    <td class="text-end fw-bold {{ $dueVal > 0 ? 'text-red' : 'text-green' }}">৳ {{ number_format($dueVal, 2) }}</td>
                    <td>
                        <span class="badge {{ $c->status === 'active' ? 'bg-teal-lt' : 'bg-red-lt' }}">{{ ucfirst($c->status) }}</span>
                    </td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1">
                            <form method="POST" action="{{ route('reseller.billing.pay', $c) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success">Pay</button>
                            </form>
                            <form method="POST" action="{{ route('reseller.clients.toggle', $c) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-secondary">{{ $c->status === 'active' ? 'Disable' : 'Enable' }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-secondary py-4">Kono billing client pawa jayni.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if ($clients->hasPages())
        <div class="card-footer">
            {{ $clients->links() }}
        </div>
    @endif
</div>
@endsection

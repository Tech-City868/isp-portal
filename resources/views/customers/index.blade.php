@extends('layouts.admin')
@section('pretitle', 'Client')
@section('title', 'Client list')
@section('actions')
    <a href="{{ route('customers.create') }}" class="btn btn-primary"><x-icon name="plus" /> New client</a>
@endsection
@section('content')
@php
    $actions = [
        'profile' => 'Bulk profile change', 'package' => 'Bulk package change', 'status' => 'Bulk status change',
        'mac_bind' => 'Bind all PPPoE MAC address', 'mac_unbind' => 'Unbind all PPPoE MAC address',
        'zone' => 'Bulk zone change', 'district' => 'Bulk district change', 'upazila' => 'Bulk thana (upazila) change',
        'client_type' => 'Bulk client type change', 'connection_type' => 'Bulk connection type change',
        'protocol_type' => 'Bulk protocol type change', 'billing_status' => 'Bulk billing status change',
        'extend_days' => 'Bulk billing date extend (din)', 'extend_to' => 'Set expiry date',
        'grace' => 'Give extension (grace)', 'grace_clear' => 'Remove extension', 'delete' => 'Delete selected clients', 'delete_force' => 'Delete selected + payment/bill (test data)', 'router' => 'Migrate to another server', 'left' => 'Mark as left client',
        'vip_on' => 'Bulk update to VIP client', 'vip_off' => 'Bulk remove from VIP client',
        'waiver_on' => 'Mark waiver (free)', 'waiver_off' => 'Remove waiver', 'sms' => 'SMS selected clients',
    ];
    $barItems = [
        ['profile', 'Bulk profile change', 'repeat'],
        ['package', 'Bulk package change', 'repeat'],
        ['status', 'Bulk status change', 'repeat'],
        ['mac_unbind', 'Unbind all PPPoE MAC address', 'unlock', 'filtered'],
        ['mac_bind', 'Bind all PPPoE MAC address', 'lock', 'filtered'],
    ];
@endphp

@include('partials.actionbar', ['kind' => 'clients', 'items' => $barItems])

<div class="row g-2 mb-3">
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Running clients" :value="number_format($tiles['running'])" color="cyan" icon="user-check" caption="Number of clients with active status" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="New clients" :value="number_format($tiles['new'])" color="teal" icon="user-plus" caption="Monthly number of clients those are new" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Renewed clients" :value="number_format($tiles['renewed'])" color="purple" icon="refresh" caption="Monthly number of newly renewed clients" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Waiver clients" :value="number_format($tiles['waiver'])" color="slate" icon="ban" caption="Number of clients those are free/personal" /></div>
</div>

<div class="card mb-3">
    <div class="card-header">
        <h3 class="card-title">Filter</h3>
        <div class="card-actions"><button class="btn btn-sm btn-navy" type="button" data-bs-toggle="collapse" data-bs-target="#filters" aria-expanded="false" aria-controls="filters">Show / Hide</button></div>
    </div>
    <div class="collapse" id="filters"><div class="card-body">
        @include('partials.filters', ['mode' => 'clients'])
    </div></div>
</div>

@include('partials.bulkbar', ['actions' => $actions, 'source' => 'clients', 'total' => $customers->total()])

<div class="card">
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr>
                <th style="width:28px"><input type="checkbox" id="check-all" class="form-check-input" aria-label="Select all"></th>
                <th>Code</th><th>Name</th><th>Phone</th><th>PPPoE ID</th><th>Package</th><th>Zone</th><th>Expiry</th><th>Status</th><th class="text-end">Action</th>
            </tr></thead>
            <tbody>
            @forelse ($customers as $c)
                <tr>
                    <td><input type="checkbox" name="ids[]" value="{{ $c->id }}" form="bulk-form" class="form-check-input row-check"></td>
                    <td class="text-secondary">{{ $c->customer_code }}</td>
                    <td class="fw-bold">{{ $c->name }}</td>
                    <td>{{ $c->phone }}</td>
                    <td>{{ $c->pppoe_username }}</td>
                    <td>{{ $c->package->name ?? '-' }}</td>
                    <td>{{ $c->zone->name ?? '-' }}</td>
                    <td>@if ($c->expiry_date)<span class="{{ $c->expiry_date->isPast() && $c->status === 'active' ? 'text-red fw-bold' : '' }}">{{ $c->expiry_date->format('d M Y') }}</span>@else - @endif</td>
                    <td>
                        @php $b = ['active' => 'bg-green-lt', 'suspended' => 'bg-red-lt', 'disconnected' => 'bg-secondary-lt'][$c->status] ?? 'bg-secondary-lt'; @endphp
                        <span class="badge {{ $b }}">{{ $c->status === 'disconnected' ? 'Left' : ucfirst($c->status) }}</span>
                        @if ($c->suspend_reason === 'expired')<span class="badge bg-orange-lt">Expired</span>@endif
                        @if ($c->extended_until && $c->extended_until->gte(today()))<span class="badge bg-purple-lt">Grace</span>@endif
                        @if ($c->is_vip)<span class="badge bg-yellow-lt">VIP</span>@endif
                        @if ($c->is_waiver)<span class="badge bg-blue-lt">Waiver</span>@endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('customers.edit', $c) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                        <form method="POST" action="{{ route('customers.toggle', $c) }}" class="d-inline">
                            @csrf
                            <button class="btn btn-sm {{ $c->status === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $c->status === 'active' ? 'Suspend' : 'Activate' }}</button>
                        </form>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#del-modal" data-action="{{ route('customers.destroy', $c) }}" data-name="{{ $c->name }}" data-user="{{ $c->pppoe_username }}">Delete</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" class="text-center text-secondary py-4">Kono client paoa jayni.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center">
        <span class="text-secondary small">Mot {{ number_format($customers->total()) }} client. Reseller er client: MAC reseller → Reseller clients</span>
        {{ $customers->links() }}
    </div>
</div>
@include('partials.delete-client')
@endsection

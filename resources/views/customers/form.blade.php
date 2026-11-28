@extends('layouts.admin')
@section('title', $customer->exists ? 'Edit customer' : 'New customer')
@section('content')
<div class="row">
    <div class="col-lg-8">
        <form method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}" class="card">
            @csrf
    @if (! empty($req))<input type="hidden" name="request_id" value="{{ $req->id }}">@endif
            @if ($customer->exists) @method('PUT') @endif
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Name</label>
                        <input name="name" value="{{ old('name', $customer->name) }}" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label">Phone</label>
                        <input name="phone" value="{{ old('phone', $customer->phone) }}" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label">Email (optional)</label>
                        <input type="email" name="email" value="{{ old('email', $customer->email) }}" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Address</label>
                        <input name="address" value="{{ old('address', $customer->address) }}" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">PPPoE username</label>
                        <input name="pppoe_username" value="{{ old('pppoe_username', $customer->pppoe_username) }}" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label">PPPoE password</label>
                        <input name="pppoe_password" value="{{ old('pppoe_password', $customer->pppoe_password) }}" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label">Package</label>
                        <select name="package_id" class="form-select" required>
                            <option value="">Select</option>
                            @foreach ($packages as $p)
                                <option value="{{ $p->id }}" @selected(old('package_id', $customer->package_id) == $p->id)>{{ $p->name }} (৳{{ number_format($p->price) }})</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-6"><label class="form-label">Router</label>
                        <select name="router" class="form-select">
                            <option value="">-</option>
                            @foreach (\App\Services\ServerList::names(old('router', $customer->router)) as $srv)
                                <option value="{{ $srv }}" @selected(old('router', $customer->router) === $srv)>{{ $srv }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-6"><label class="form-label">Reseller</label>
                        <select name="reseller_id" class="form-select">
                            <option value="">Direct customer (reseller nai)</option>
                            @foreach ($resellers as $r)
                                <option value="{{ $r->id }}" @selected(old('reseller_id', $customer->reseller_id) == $r->id)>{{ $r->name }}</option>
                            @endforeach
                        </select>
                        <div class="form-hint">Reseller dile monthly invoice hobe na, reseller er balance theke daily charge katbe.</div></div>
                    @php
                        $lk = fn ($t) => $lookups->get($t, collect());
                        $lkFields = [
                            ['zone_id', 'zone', 'Zone'], ['sub_zone_id', 'sub_zone', 'Sub zone'], ['box_id', 'box', 'Box'],
                            ['connection_type_id', 'connection_type', 'Connection type'], ['client_type_id', 'client_type', 'Client type'],
                            ['protocol_type_id', 'protocol_type', 'Protocol type'], ['billing_status_id', 'billing_status', 'Billing status'],
                            ['district_id', 'district', 'District'], ['upazila_id', 'upazila', 'Upazila'], ['profile_id', 'profile', 'Profile'],
                        ];
                    @endphp
                    @foreach ($lkFields as $f)
                        <div class="col-md-4"><label class="form-label">{{ $f[2] }}</label>
                            <select name="{{ $f[0] }}" id="{{ $f[0] }}" class="form-select">
                                <option value="">-</option>
                                @foreach ($lk($f[1]) as $l)
                                    <option value="{{ $l->id }}" data-parent="{{ $l->parent_id }}" @selected(old($f[0], $customer->{$f[0]}) == $l->id)>{{ $l->name }}</option>
                                @endforeach
                            </select></div>
                    @endforeach
                    <div class="col-md-6"><label class="form-check"><input type="checkbox" name="is_vip" value="1" class="form-check-input" @checked(old('is_vip', $customer->is_vip))><span class="form-check-label">VIP client (due/expiry te auto suspend hobe na)</span></label></div>
                    <div class="col-md-6"><label class="form-check"><input type="checkbox" name="is_waiver" value="1" class="form-check-input" @checked(old('is_waiver', $customer->is_waiver))><span class="form-check-label">Waiver client (free/personal, bill toiri hobe na)</span></label></div>
                    <div class="col-md-3"><label class="form-label">Road no</label>
                        <input name="road_no" value="{{ old('road_no', $customer->road_no) }}" class="form-control"></div>
                    <div class="col-md-3"><label class="form-label">House no</label>
                        <input name="house_no" value="{{ old('house_no', $customer->house_no) }}" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">R. address</label>
                        <input name="r_address" value="{{ old('r_address', $customer->r_address) }}" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">NID</label>
                        <input name="nid" value="{{ old('nid', $customer->nid) }}" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Device</label>
                        <input name="device" value="{{ old('device', $customer->device) }}" class="form-control" placeholder="Router / ONU model"></div>
                    <div class="col-md-4"><label class="form-label">Purchase date</label>
                        <input type="date" name="purchase_date" value="{{ old('purchase_date', optional($customer->purchase_date)->toDateString()) }}" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Assigned employee</label>
                        <input name="assigned_employee" value="{{ old('assigned_employee', $customer->assigned_employee) }}" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">MAC address</label>
                        <input name="mac_address" value="{{ old('mac_address', $customer->mac_address) }}" class="form-control" placeholder="AA:BB:CC:DD:EE:FF">
                        <label class="form-check mt-2 mb-0"><input type="checkbox" name="mac_bound" value="1" class="form-check-input" @checked(old('mac_bound', $customer->mac_bound))><span class="form-check-label">Ei MAC e lock (onno device e connect hobe na)</span></label></div>
                    <div class="col-12"><label class="form-label">Remarks</label>
                        <input name="remarks" value="{{ old('remarks', $customer->remarks) }}" class="form-control"></div>
                    @unless ($customer->exists)
                    <div class="col-12"><input type="hidden" name="generate_bill" value="0">
                        <label class="form-check"><input type="checkbox" name="generate_bill" value="1" class="form-check-input" checked><span class="form-check-label">Ei mashe er bill auto toiri koro (Billing list e ashbe). Purono client migrate korle tick tule dao.</span></label></div>
                    @endunless
                    <div class="col-md-3"><label class="form-label">Monthly bill (৳)</label>
                        <input type="number" step="0.01" min="0" name="monthly_bill" value="{{ old('monthly_bill', $customer->monthly_bill) }}" class="form-control" placeholder="faka = package price"></div>
                    <div class="col-md-3"><label class="form-label">Billing day (1-31)</label>
                        <input type="number" min="1" max="31" name="billing_day" value="{{ old('billing_day', $customer->billing_day) }}" class="form-control" placeholder="faka = 10"></div>
                    <div class="col-md-4"><label class="form-label">Connection date</label>
                        <input type="date" name="connection_date" value="{{ old('connection_date', optional($customer->connection_date)->toDateString()) }}" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Expiry date</label>
                        <input type="date" name="expiry_date" value="{{ old('expiry_date', optional($customer->expiry_date)->toDateString()) }}" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            @foreach (['active', 'suspended', 'disconnected'] as $s)
                                <option value="{{ $s }}" @selected(old('status', $customer->status) === $s)>{{ ucfirst($s) }}</option>
                            @endforeach
                        </select></div>
                </div>
            </div>
            <div class="card-footer text-end">
                <a href="{{ route('customers.index') }}" class="btn btn-link">Cancel</a>
                <button class="btn btn-primary">Save</button>
            </div>
        </form>

        @if ($customer->exists)
        <form method="POST" action="{{ route('customers.portal-password', $customer) }}" class="card mt-3"
              onsubmit="return confirm('Notun portal password toiri hobe, purono ta kaj korbe na. Continue?')">
            @csrf
            <div class="card-body d-flex align-items-center justify-content-between gap-3">
                <div>
                    <div class="fw-bold">Customer panel login</div>
                    <div class="text-secondary small">Login: phone ba PPPoE ID {{ $customer->portal_password ? '(password set ache)' : '(password ekhono set hoyni)' }}</div>
                </div>
                <button class="btn btn-outline-secondary">Generate password</button>
            </div>
        </form>
        @endif
    </div>
</div>
<script>
(function () {
    var pairs = [['zone_id', 'sub_zone_id'], ['sub_zone_id', 'box_id'], ['district_id', 'upazila_id']];
    function apply(pid, cid) {
        var p = document.getElementById(pid), c = document.getElementById(cid);
        if (!p || !c) return;
        var v = p.value;
        Array.prototype.forEach.call(c.options, function (o) {
            if (!o.value) return;
            var show = !v || o.getAttribute('data-parent') === v;
            o.hidden = !show; o.disabled = !show;
        });
        if (c.selectedOptions.length && c.selectedOptions[0].disabled) { c.value = ''; }
    }
    pairs.forEach(function (x) {
        var p = document.getElementById(x[0]);
        if (!p) return;
        p.addEventListener('change', function () {
            apply(x[0], x[1]);
            var c = document.getElementById(x[1]);
            if (c) c.dispatchEvent(new Event('change'));
        });
    });
    pairs.forEach(function (x) { apply(x[0], x[1]); });
})();
</script>
@if ($customer->exists)
<div class="row"><div class="col-lg-8"><div class="card mt-3 border-danger"><div class="card-body d-flex justify-content-between align-items-center">
    <div><div class="fw-bold text-danger">Delete client</div><div class="text-secondary small">Test client muchte ba vul client soranor jonno.</div></div>
    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#del-modal" data-action="{{ route('customers.destroy', $customer) }}" data-name="{{ $customer->name }}" data-user="{{ $customer->pppoe_username }}">Delete</button>
</div></div></div></div>
@endif
@include('partials.delete-client')
@endsection

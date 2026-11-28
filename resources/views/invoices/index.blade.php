@extends('layouts.admin')
@section('pretitle', 'Billing')
@section('title', 'Billing list')
@section('actions')
    <form method="POST" action="{{ route('invoices.generate') }}" class="d-inline">
        @csrf
        <input type="hidden" name="month" value="{{ $month }}">
        <button class="btn btn-primary">Generate invoices ({{ $month }})</button>
    </form>
@endsection
@section('content')
@if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
@php
    $actions = [
        'enable' => 'Enable selected clients', 'disable' => 'Disable selected clients',
        'status' => 'Bulk status change', 'zone' => 'Bulk zone change', 'district' => 'Bulk district change',
        'upazila' => 'Bulk thana (upazila) change', 'extend_days' => 'Bulk billing date extend (din)', 'extend_to' => 'Set expiry date',
        'grace' => 'Give extension (grace)', 'grace_clear' => 'Remove extension', 'delete' => 'Delete selected clients', 'delete_force' => 'Delete selected + payment/bill (test data)', 'router' => 'Migrate to another server',
        'vip_on' => 'Bulk update to VIP client', 'vip_off' => 'Bulk remove from VIP client',
        'package' => 'Bulk package change', 'profile' => 'Bulk profile change', 'sms' => 'SMS selected clients',
    ];
    $barItems = [
        ['disable', 'Disable selected clients', 'ban'],
        ['status', 'Bulk status change', 'repeat'],
        ['zone', 'Bulk zone change', 'repeat'],
        ['district', 'Bulk district change', 'repeat'],
        ['upazila', 'Bulk thana change', 'repeat'],
        ['enable', 'Enable selected clients', 'check-circle'],
        ['__print', 'Download invoice'],
        ['sms', 'SMS selected clients', 'send'],
        ['extend_days', 'Bulk billing date extend', 'repeat'],
        ['vip_on', 'Bulk update to VIP client', 'star'],
        ['vip_off', 'Bulk remove from VIP client', 'user-x'],
        ['profile', 'Bulk profile change', 'repeat'],
    ];
    $f = fn ($v) => number_format($v, 0);
@endphp

@include('partials.actionbar', ['kind' => 'invoices', 'items' => $barItems])

<div class="row g-2 mb-3">
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Paid client" :value="number_format($tiles['paid'])" color="cyan" icon="users" caption="Monthly paid client" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Unpaid client" :value="number_format($tiles['unpaid'])" color="teal" icon="users" caption="Monthly unpaid client" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Received bill" :value="$f($tiles['received'])" color="purple" icon="wallet" caption="Monthly received bill" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Due amount" :value="$f($tiles['due'])" color="slate" icon="alert" caption="All over due amount" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Generated bill" :value="$f($tiles['generated'])" color="cyan" icon="file-text" caption="Monthly generated bill" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Advance amount" :value="$f($tiles['advance'])" color="teal" icon="wallet" caption="Monthly advance amount" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Monthly bill" :value="$f($tiles['monthly'])" color="purple" icon="calendar" caption="Current month total customer monthly bill" /></div>
</div>

<div class="card mb-3">
    <div class="card-header">
        <h3 class="card-title">Filter</h3>
        <div class="card-actions"><button class="btn btn-sm btn-navy" type="button" data-bs-toggle="collapse" data-bs-target="#filters">Show / Hide</button></div>
    </div>
    <div class="collapse show" id="filters"><div class="card-body">
        @include('partials.filters', ['mode' => 'billing'])
    </div></div>
</div>

@include('partials.bulkbar', ['actions' => $actions, 'source' => 'billing', 'total' => $invoices->total()])

<div class="card">
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr>
                <th style="width:28px"><input type="checkbox" id="check-all" class="form-check-input" aria-label="Select all"></th>
                <th>C.Code</th><th>ID/IP</th><th>Cus. Name</th><th>Mobile number</th><th>Zone</th><th>Cus. Type</th><th>Conn. Type</th>
                <th>R.Address</th><th>Package</th><th>Speed</th><th>Ex.Date</th>
                <th class="text-end">M.Bill</th><th class="text-end">Received</th>
                <th class="text-end">Balance due</th><th class="text-end">Advance</th><th>Payment date</th>
                <th>Server</th><th>M.Status</th><th>B.Status</th><th>Action</th>
            </tr></thead>
            <tbody>
            @forelse ($invoices as $i)
                @php
                    $c = $i->customer;
                    $due = $i->due;
                    $adv = max(0, (float) $i->paid_amount - (float) $i->amount);
                    $isOnline = in_array($c->pppoe_username, $online, true);
                    $expired = $c->expiry_date && $c->expiry_date->isPast() && $c->status === 'active';
                    $info = 'Address: ' . ($c->address ?: '-') . "\nEmail: " . ($c->email ?: '-')
                        . "\nPackage price: ৳" . number_format($c->package->price ?? 0)
                        . ($c->is_vip ? "\nVIP client" : '') . ($c->is_waiver ? "\nWaiver client" : '');
                    $b = ['paid' => 'bg-green', 'partial' => 'bg-yellow', 'unpaid' => 'bg-red'][$i->status] ?? 'bg-secondary';
                @endphp
                <tr>
                    <td><input type="checkbox" name="ids[]" value="{{ $i->id }}" form="bulk-form" class="form-check-input row-check"></td>
                    <td class="text-secondary">{{ $c->customer_code }}@if ($c->is_vip)<span class="badge bg-yellow-lt ms-1">VIP</span>@endif</td>
                    <td>
                        <div class="fw-bold">{{ $c->pppoe_username }}</div>
                        <div class="d-flex align-items-center gap-2">
                            <form method="POST" action="{{ route('customers.sync', $c) }}" class="d-inline">
                                @csrf<button class="btn btn-link p-0 text-azure" title="RADIUS e sync koro"><x-icon name="refresh" /></button>
                            </form>
                            <span class="status-dot {{ $isOnline ? 'status-dot-animated bg-green' : 'bg-secondary' }}" title="{{ $isOnline ? 'Online' : 'Offline' }}"></span>
                        </div>
                    </td>
                    <td>
                        <div class="fw-bold">{{ $c->name }}</div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-azure" title="{{ $info }}"><x-icon name="info" /></span>
                            <a href="{{ route('customers.edit', $c) }}" class="text-azure" title="Edit client"><x-icon name="edit" /></a>
                        </div>
                    </td>
                    <td>{{ $c->phone }} <a href="{{ route('customers.edit', $c) }}" class="text-azure" title="Edit"><x-icon name="edit" /></a></td>
                    <td>{{ $c->zone->name ?? '-' }}</td>
                    <td>{{ $c->clientType->name ?? '-' }}</td>
                    <td>{{ $c->connectionType->name ?? '-' }}</td>
                    <td>{{ $c->r_address ?: '' }}</td>
                    <td>{{ $c->package->name ?? '-' }}</td>
                    <td>{{ $c->package ? $c->package->download_mbps . ' Mbps' : '-' }}</td>
                    <td>
                        <form method="POST" action="{{ route('invoices.extend', $i) }}" class="d-inline-flex align-items-center gap-1 position-relative">
                            @csrf
                            <span class="{{ $i->due_date->isPast() && $i->status !== 'paid' ? 'text-red fw-bold' : '' }}" title="Bill due date: {{ $i->due_date->format('d M Y') }}">{{ $i->due_date->format('d') }}</span>
                            @if (in_array($i->status, ['unpaid', 'partial'], true))
                                <input type="date" name="date" class="expiry-picker" min="{{ today()->addDay()->toDateString() }}" tabindex="-1" aria-label="Bill time extend" onchange="this.form.submit()">
                                <button type="button" class="btn btn-sm btn-icon btn-outline-secondary" title="Bill time extend (notun due date)"
                                        onclick="var d=this.previousElementSibling; if (d.showPicker) { d.showPicker(); } else { d.click(); }"><x-icon name="calendar" /></button>
                            @endif
                        </form>
                    </td>
                    <td class="text-end">{{ number_format($i->amount, 2) }}</td>
                    <td class="text-end">{{ number_format($i->paid_amount, 2) }}</td>
                    
                    @php $pd = (float) ($prev[$c->id] ?? 0); $totalDue = $due + $pd; @endphp
                    <td class="text-end {{ $totalDue > 0 ? 'text-red' : '' }}">{{ $totalDue > 0 ? number_format($totalDue, 2) : '' }}@if ($pd > 0 && $due > 0)<div class="text-secondary" style="font-size:.65rem">ager due ৳{{ number_format($pd, 2) }}</div>@endif</td>
                    <td class="text-end text-green">{{ $adv > 0 ? number_format($adv, 2) : '' }}</td>
                    <td>{{ $i->payments_max_paid_at ? \Illuminate\Support\Carbon::parse($i->payments_max_paid_at)->format('M-d-Y') : '' }}</td>
                    <td>{{ $c->router ?: '-' }}</td>
                    <td>
                        <form method="POST" action="{{ route('customers.toggle', $c) }}">
                            @csrf
                            <label class="form-check form-switch m-0">
                                <input type="checkbox" class="form-check-input" @checked($c->status === 'active') @disabled($c->status === 'disconnected') onchange="this.form.submit()" title="{{ $c->status === 'disconnected' ? 'Left client' : ($c->status === 'active' ? 'Enabled' : 'Disabled') }}">
                            </label>
                        </form>
                    </td>
                    <td>
                        @if ($i->status === 'paid')
                            <a href="{{ route('invoices.show', $i) }}" class="badge {{ $b }} text-white text-decoration-none" title="Bill dekho">Paid</a>
                        @else
                            <button type="button" class="badge {{ $b }} text-white border-0 pay-btn" style="cursor:pointer" title="Click kore payment nao"
                                    data-bs-toggle="modal" data-bs-target="#pay-modal"
                                    data-action="{{ route('invoices.collect', $i) }}" data-name="{{ $c->name }} ({{ $c->pppoe_username }})" data-invoice="{{ $i->invoice_no }}" data-due="{{ $due + (float) ($prev[$c->id] ?? 0) }}">{{ ucfirst($i->status) }}</button>
                        @endif
                    </td>
                    <td>
                        <div class="dropdown">
                            <a href="#" class="btn btn-sm btn-icon btn-ghost-secondary" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-label="Actions"><x-icon name="dots" /></a>
                            <div class="dropdown-menu dropdown-menu-end">
                                <a class="dropdown-item" href="{{ route('invoices.show', $i) }}">{{ $i->status === 'paid' ? 'View bill' : 'Collect payment' }}</a>
                                <a class="dropdown-item" href="{{ route('customers.edit', $c) }}">Edit client</a>
                                <form method="POST" action="{{ route('print.invoice-docs') }}" target="_blank">
                                    @csrf<input type="hidden" name="ids[]" value="{{ $i->id }}">
                                    <button class="dropdown-item">Print invoice</button>
                                </form>
                                <form method="POST" action="{{ route('customers.sync', $c) }}">
                                    @csrf<button class="dropdown-item">Sync to RADIUS</button>
                                </form>
                                <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#del-modal" data-action="{{ route('customers.destroy', $c) }}" data-name="{{ $c->name }}" data-user="{{ $c->pppoe_username }}">Delete client</button>
                            </div>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="21" class="text-center text-secondary py-4">Ei filter e kono invoice nai. "Generate invoices" chapo.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center">
        <span class="text-secondary small">Mot {{ number_format($invoices->total()) }} invoice</span>
        {{ $invoices->links() }}
    </div>
</div>
<script>
(function () {
    var btn = document.getElementById('btn-print-selected');
    if (!btn) return;
    btn.addEventListener('click', function () {
        var ids = [];
        document.querySelectorAll('.row-check').forEach(function (c) { if (c.checked) ids.push(c.value); });
        if (!ids.length) { alert('Age invoice select koro (checkbox).'); return; }
        var f = document.createElement('form');
        f.method = 'POST'; f.action = '{{ route('print.invoice-docs') }}'; f.target = '_blank';
        var t = document.createElement('input'); t.type = 'hidden'; t.name = '_token'; t.value = '{{ csrf_token() }}'; f.appendChild(t);
        ids.forEach(function (id) { var i = document.createElement('input'); i.type = 'hidden'; i.name = 'ids[]'; i.value = id; f.appendChild(i); });
        document.body.appendChild(f); f.submit(); document.body.removeChild(f);
    });
})();
</script>
<div class="modal modal-blur fade" id="pay-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="pay-form" class="modal-content">
            @csrf
            <input type="hidden" name="back" value="list">
            <div class="modal-header"><h5 class="modal-title" id="pay-title">Collect payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-6"><label class="form-label">Amount (৳)</label><input type="number" step="0.01" min="0" name="amount" id="pay-amount" class="form-control"></div>
                    <div class="col-6"><label class="form-label">Method</label>
                        <select name="method" class="form-select">@foreach (\App\Services\Accounting::METHODS as $m)<option value="{{ $m }}">{{ ucfirst($m) }}</option>@endforeach</select></div>
                    <div class="col-12"><label class="form-label">TrxID (optional)</label><input name="trx_id" class="form-control"></div>
                </div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary">Receive payment</button></div>
        </form>
    </div>
</div>
<script>
(function () {
    var m = document.getElementById('pay-modal');
    if (!m) return;
    m.addEventListener('show.bs.modal', function (e) {
        var b = e.relatedTarget; if (!b) return;
        document.getElementById('pay-form').action = b.getAttribute('data-action');
        document.getElementById('pay-title').textContent = b.getAttribute('data-invoice') + ' · ' + b.getAttribute('data-name');
        document.getElementById('pay-amount').value = b.getAttribute('data-due');
    });
})();
</script>
@include('partials.delete-client')
@endsection

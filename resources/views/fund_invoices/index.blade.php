@extends('layouts.admin')
@section('pretitle', 'MAC reseller')
@section('title', 'Reseller funding')
@section('actions')
    <a href="{{ route('reseller-funding.index') }}" class="btn btn-navy d-print-none">Fund history</a>
    <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-navy d-print-none"><x-icon name="file" /> Download Excel</a>
    <button type="button" class="btn btn-navy d-print-none" onclick="window.print()"><x-icon name="file-text" /> Download PDF</button>
    <button type="button" class="btn btn-primary d-print-none" data-bs-toggle="modal" data-bs-target="#give-modal"><x-icon name="plus" /> Give fund</button>
@endsection
@section('content')
@php $methods = \App\Services\Accounting::METHODS; @endphp
@if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

<div class="row g-2 mb-3">
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Fund given" :value="'৳ ' . number_format($tot->f)" color="cyan" icon="wallet" caption="Filter onujayi" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Received" :value="'৳ ' . number_format($tot->p)" color="teal" icon="check-circle" caption="Payment paoa gese" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Discount" :value="'৳ ' . number_format($tot->d)" color="purple" icon="credit-card" caption="Reseller ke discount" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Due amount" :value="'৳ ' . number_format($tot->due)" color="red" icon="alert" caption="Reseller er kach theke paona" /></div>
</div>

<div class="card mb-3 d-print-none">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3"><label class="form-label">MAC reseller</label>
                <select name="reseller" class="form-select"><option value="">All</option>
                    @foreach ($resellers as $r)<option value="{{ $r->id }}" @selected((string) request('reseller') === (string) $r->id)>{{ $r->name }}</option>@endforeach</select></div>
            <div class="col-md-5"><label class="form-label">Transaction status</label>
                <div class="pt-1">@foreach (['fund' => 'Fund', 'due' => 'Due', 'paid' => 'Paid', 'discount' => 'Discount', 'advance' => 'Advance', 'received' => 'Received'] as $k => $v)
                    <label class="form-check form-check-inline"><input type="checkbox" class="form-check-input" name="status[]" value="{{ $k }}" @checked(in_array($k, (array) request('status', [])))><span class="form-check-label">{{ $v }}</span></label>
                @endforeach</div></div>
            <div class="col-md-2"><label class="form-label">From</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
            <div class="col-md-2"><label class="form-label">To</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">Payment by</label>
                <select name="method" class="form-select"><option value="">All</option>@foreach ($methods as $m)<option value="{{ $m }}" @selected(request('method') === $m)>{{ ucfirst($m) }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Received by</label>
                <select name="received_by" class="form-select"><option value="">All</option>@foreach ($receivers as $x)<option value="{{ $x }}" @selected(request('received_by') === $x)>{{ $x }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Restrict status</label>
                <select name="restrict" class="form-select"><option value="">All</option><option value="blocked" @selected(request('restrict') === 'blocked')>Blocked</option><option value="unblocked" @selected(request('restrict') === 'unblocked')>Unblocked</option></select></div>
            <div class="col-auto"><button class="btn btn-info">Apply filter</button> <a href="{{ route('fund-invoices.index') }}" class="btn btn-danger">Clear filter</a></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-print-none">
        <h3 class="card-title">Fund invoices</h3>
        <div class="card-actions">
            <form method="POST" action="{{ route('fund-invoices.restrict-bulk') }}" id="bulk-form" class="d-flex gap-2 align-items-center">
                @csrf<input type="hidden" name="ids" id="bulk-ids">
                <span class="text-secondary small">Selected reseller er online fund recharge:</span>
                <button name="do" value="block" class="btn btn-sm btn-outline-danger">Block</button>
                <button name="do" value="unblock" class="btn btn-sm btn-outline-success">Unblock</button>
            </form>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr>
                <th class="d-print-none"><input type="checkbox" class="form-check-input" id="fi-all"></th>
                <th>Reseller name</th><th>Invoice number</th><th class="text-end">Fund</th><th class="text-end">Payment</th><th class="text-end">Discount</th><th class="text-end">Due</th>
                <th>Funding date</th><th>Fund given by</th><th>Received (last)</th><th>Received by (last)</th><th>Remarks</th>
                <th class="d-print-none">Trans. status</th><th class="d-print-none">Restrict online payment</th><th class="d-print-none">Action</th>
            </tr></thead>
            <tbody>
            @forelse ($rows as $r)
                @php $due = round($r->fund_amount - $r->discount - $r->paid_amount, 2); $net = round($r->paid_amount - $r->refunded, 2); @endphp
                <tr>
                    <td class="d-print-none"><input type="checkbox" class="form-check-input fi-check" value="{{ $r->id }}"></td>
                    <td class="fw-bold">{{ $r->reseller }}</td><td><a href="{{ route('fund-invoices.show', $r->id) }}">{{ $r->invoice_no }}</a></td>
                    <td class="text-end">{{ number_format($r->fund_amount - $r->refunded, 2) }}</td><td class="text-end">{{ number_format($net, 2) }}</td>
                    <td class="text-end">{{ number_format($r->discount, 2) }}</td>
                    <td class="text-end {{ $due > 0 ? 'text-red fw-bold' : '' }}">{{ number_format($due, 2) }}</td>
                    <td>{{ \Illuminate\Support\Carbon::parse($r->funding_date)->format('d/m/Y') }}</td><td>{{ $r->given_by }}</td>
                    <td>{{ $r->last_paid ? \Illuminate\Support\Carbon::parse($r->last_paid)->format('d/m/Y') : '-' }}</td><td>{{ $r->last_by ?: '-' }}</td><td class="wrap">{{ $r->remarks ?: '' }}</td>
                    <td class="text-nowrap d-print-none">
                        @if ($due > 0)<button type="button" class="btn btn-sm btn-secondary pay-btn" data-bs-toggle="modal" data-bs-target="#pay-modal" data-action="{{ route('fund-invoices.pay', $r->id) }}" data-title="{{ $r->reseller }} · {{ $r->invoice_no }}" data-due="{{ $due }}">Pay</button>@endif
                        <span class="badge {{ $due > 0 ? 'bg-red text-white' : 'bg-green text-white' }}">{{ $due > 0 ? 'Due' : 'Paid' }}</span>
                        @if ($net > 0)<button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#refund-modal" data-action="{{ route('fund-invoices.refund', $r->id) }}" data-title="{{ $r->reseller }} · {{ $r->invoice_no }}" data-max="{{ $net }}">Refund</button>@endif
                    </td>
                    <td class="d-print-none">
                        <form method="POST" action="{{ route('fund-invoices.restrict', $r->reseller_id) }}">@csrf
                            <button class="btn btn-sm {{ $r->blocked ? 'btn-danger' : 'btn-success' }}">{{ $r->blocked ? 'Blocked' : 'Unblocked' }}</button></form>
                    </td>
                    <td class="text-nowrap d-print-none">
                        <a href="{{ route('fund-invoices.show', $r->id) }}" class="btn btn-sm btn-icon btn-ghost-primary" title="Dekho"><x-icon name="info" /></a>
                        <form method="POST" action="{{ route('fund-invoices.destroy', $r->id) }}" class="d-inline" onsubmit="return confirm('Fund delete korbe? Reseller er wallet theke fund soriye newa hobe (fund kharoch hoye gele hobe na).')">@csrf @method('DELETE')<button class="btn btn-sm btn-icon btn-ghost-danger" title="Delete">×</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="15" class="text-center text-secondary py-4">Kono fund invoice nai. Upore <b>Give fund</b> chapo.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center d-print-none">
        <span class="text-secondary small">Mot {{ number_format($rows->total()) }} ta</span>{{ $rows->links() }}
    </div>
</div>

<div class="modal modal-blur fade" id="give-modal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="{{ route('fund-invoices.store') }}" class="modal-content">@csrf
        <div class="modal-header"><h5 class="modal-title">Give fund</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><div class="row g-2">
            <div class="col-12"><label class="form-label">MAC reseller</label>
                <select name="reseller_id" class="form-select" required><option value="">Select</option>@foreach ($resellers as $r)<option value="{{ $r->id }}" @selected(old('reseller_id') == $r->id)>{{ $r->name }}</option>@endforeach</select></div>
            <div class="col-6"><label class="form-label">Fund amount (৳)</label><input type="number" step="0.01" min="1" name="fund_amount" value="{{ old('fund_amount') }}" class="form-control" required></div>
            <div class="col-6"><label class="form-label">Discount (৳)</label><input type="number" step="0.01" min="0" name="discount" value="{{ old('discount') }}" class="form-control"></div>
            <div class="col-6"><label class="form-label">Ekhon payment paoa gese (৳)</label><input type="number" step="0.01" min="0" name="pay_now" value="{{ old('pay_now') }}" class="form-control" placeholder="0 = due thakbe"></div>
            <div class="col-6"><label class="form-label">Method</label><select name="method" class="form-select">@foreach ($methods as $m)<option value="{{ $m }}" @selected(old('method', 'cash') === $m)>{{ ucfirst($m) }}</option>@endforeach</select></div>
            <div class="col-6"><label class="form-label">TrxID / reference</label><input name="reference" value="{{ old('reference') }}" class="form-control"></div>
            <div class="col-6"><label class="form-label">Funding date</label><input type="date" name="funding_date" value="{{ old('funding_date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" class="form-control" required></div>
            <div class="col-12"><label class="form-label">Remarks</label><input name="remarks" value="{{ old('remarks') }}" class="form-control" maxlength="255"></div>
            <div class="col-12 text-secondary small">Fund wallet e <b>shathe shathe</b> jog hoy. Payment bad thakle ba kom hole baki ta <b>Due</b> thake, pore <b>Pay</b> diye collect koro.</div>
        </div></div>
        <div class="modal-footer"><button class="btn btn-primary">Give fund</button></div>
    </form></div></div>

<div class="modal modal-blur fade" id="pay-modal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered">
    <form method="POST" id="pay-form" class="modal-content">@csrf
        <div class="modal-header"><h5 class="modal-title" id="pay-title">Pay</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><div class="row g-2">
            <div class="col-6"><label class="form-label">Amount (৳)</label><input type="number" step="0.01" min="0.01" name="amount" id="pay-amount" class="form-control" required></div>
            <div class="col-6"><label class="form-label">Method</label><select name="method" class="form-select">@foreach ($methods as $m)<option value="{{ $m }}">{{ ucfirst($m) }}</option>@endforeach</select></div>
            <div class="col-6"><label class="form-label">Date</label><input type="date" name="paid_date" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="form-control"></div>
            <div class="col-6"><label class="form-label">TrxID</label><input name="reference" class="form-control"></div>
        </div></div>
        <div class="modal-footer"><button class="btn btn-success">Receive payment</button></div>
    </form></div></div>

<div class="modal modal-blur fade" id="refund-modal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered">
    <form method="POST" id="refund-form" class="modal-content">@csrf
        <div class="modal-header"><h5 class="modal-title" id="refund-title">Refund</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><div class="row g-2">
            <div class="col-6"><label class="form-label">Refund amount (৳)</label><input type="number" step="0.01" min="0.01" name="amount" id="refund-amount" class="form-control" required></div>
            <div class="col-6"><label class="form-label">Taka ferot method</label><select name="method" class="form-select">@foreach ($methods as $m)<option value="{{ $m }}">{{ ucfirst($m) }}</option>@endforeach</select></div>
            <div class="col-12"><label class="form-label">Note</label><input name="note" class="form-control" maxlength="200"></div>
            <div class="col-12 text-secondary small">Refund korle reseller er <b>wallet theke oi fund kome</b> jabe. Wallet e balance kom thakle refund hobe na.</div>
        </div></div>
        <div class="modal-footer"><button class="btn btn-primary">Refund</button></div>
    </form></div></div>
<script>
(function () {
    function wire(id, formId, titleId, amountId, attr) {
        var m = document.getElementById(id);
        if (!m) return;
        m.addEventListener('show.bs.modal', function (e) {
            var b = e.relatedTarget; if (!b) return;
            document.getElementById(formId).action = b.getAttribute('data-action');
            document.getElementById(titleId).textContent = b.getAttribute('data-title');
            document.getElementById(amountId).value = b.getAttribute(attr);
            document.getElementById(amountId).max = b.getAttribute(attr);
        });
    }
    wire('pay-modal', 'pay-form', 'pay-title', 'pay-amount', 'data-due');
    wire('refund-modal', 'refund-form', 'refund-title', 'refund-amount', 'data-max');
    var all = document.getElementById('fi-all');
    if (all) all.addEventListener('change', function () { document.querySelectorAll('.fi-check').forEach(function (c) { c.checked = all.checked; }); });
    document.getElementById('bulk-form').addEventListener('submit', function (e) {
        var ids = []; document.querySelectorAll('.fi-check').forEach(function (c) { if (c.checked) ids.push(c.value); });
        if (!ids.length) { e.preventDefault(); alert('Age row select koro (checkbox).'); return; }
        document.getElementById('bulk-ids').value = ids.join(',');
    });
})();
</script>
@endsection

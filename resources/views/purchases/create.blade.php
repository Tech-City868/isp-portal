@extends('layouts.admin')
@section('pretitle', 'Purchase')
@section('title', 'New purchase')
@section('content')
<form method="POST" action="{{ route('purchases.store') }}" class="card">
    @csrf
    <div class="card-body">
        @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
        <div class="row g-3 mb-3">
            <div class="col-md-4"><label class="form-label">Supplier</label>
                <select name="supplier_id" class="form-select" required><option value="">Select</option>
                    @foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected(old('supplier_id') == $s->id)>{{ $s->name }}</option>@endforeach</select>
                @if ($suppliers->isEmpty())<div class="form-hint text-danger">Age Purchase → Supplier add koro.</div>@endif</div>
            <div class="col-md-3"><label class="form-label">Date</label><input type="date" name="purchase_date" value="{{ old('purchase_date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" class="form-control" required></div>
            <div class="col-md-3"><label class="form-label">Invoice no</label><input name="invoice_no" value="{{ old('invoice_no') }}" class="form-control"></div>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter" id="lines">
                <thead><tr><th>Item</th><th style="width:130px">Qty</th><th style="width:150px">Unit price</th><th style="width:150px" class="text-end">Amount</th></tr></thead>
                <tbody>
                @for ($i = 0; $i < 5; $i++)
                    <tr class="line">
                        <td><select name="lines[{{ $i }}][item_id]" class="form-select"><option value="">-</option>
                            @foreach ($items as $it)<option value="{{ $it->id }}" @selected(old("lines.$i.item_id") == $it->id)>{{ $it->name }} ({{ $it->unit }})</option>@endforeach</select></td>
                        <td><input type="number" step="0.01" min="0" name="lines[{{ $i }}][qty]" value="{{ old("lines.$i.qty") }}" class="form-control"></td>
                        <td><input type="number" step="0.01" min="0" name="lines[{{ $i }}][unit_price]" value="{{ old("lines.$i.unit_price") }}" class="form-control"></td>
                        <td class="text-end line-amt">0.00</td>
                    </tr>
                @endfor
                </tbody>
                <tfoot><tr><td colspan="3" class="text-end fw-bold">Total</td><td class="text-end fw-bold" id="total">0.00</td></tr></tfoot>
            </table>
        </div>
        <button type="button" class="btn btn-outline-secondary btn-sm mb-3" id="add-line">+ Add row</button>
        <div class="row g-3">
            <div class="col-md-3"><label class="form-label">Ekhon paid (৳)</label><input type="number" step="0.01" min="0" name="paid" value="{{ old('paid') }}" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">Method</label>
                <select name="method" class="form-select">@foreach (\App\Services\Accounting::METHODS as $m)<option value="{{ $m }}" @selected(old('method', 'cash') === $m)>{{ ucfirst($m) }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label">Note</label><input name="note" value="{{ old('note') }}" class="form-control"></div>
        </div>
    </div>
    <div class="card-footer text-end">
        <a href="{{ route('purchases.index') }}" class="btn btn-link">Cancel</a>
        <button class="btn btn-primary">Save purchase</button>
    </div>
</form>
<script>
(function () {
    var body = document.querySelector('#lines tbody'), n = body.querySelectorAll('tr.line').length;
    function calc() {
        var t = 0;
        body.querySelectorAll('tr.line').forEach(function (r) {
            var q = parseFloat(r.querySelector('[name$="[qty]"]').value) || 0, p = parseFloat(r.querySelector('[name$="[unit_price]"]').value) || 0;
            r.querySelector('.line-amt').textContent = (q * p).toFixed(2); t += q * p;
        });
        document.getElementById('total').textContent = t.toFixed(2);
    }
    document.getElementById('add-line').addEventListener('click', function () {
        var r = body.querySelector('tr.line').cloneNode(true);
        r.querySelectorAll('select,input').forEach(function (i) { i.value = ''; i.name = i.name.replace(/lines\[\d+\]/, 'lines[' + n + ']'); });
        n++; body.appendChild(r); calc();
    });
    body.addEventListener('input', calc); calc();
})();
</script>
@endsection

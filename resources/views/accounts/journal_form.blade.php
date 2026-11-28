@extends('layouts.admin')
@section('pretitle', 'Accounting')
@section('title', 'New journal entry')
@section('content')
<form method="POST" action="{{ route('accounts.journal.store') }}" class="card">
    @csrf
    <div class="card-body">
        @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
        <div class="row g-3 mb-3">
            <div class="col-md-3"><label class="form-label">Date</label><input type="date" name="date" value="{{ old('date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Narration</label><input name="narration" value="{{ old('narration') }}" class="form-control" maxlength="255" required></div>
            <div class="col-md-3"><label class="form-label">Reference</label><input name="reference" value="{{ old('reference') }}" class="form-control"></div>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter" id="jl">
                <thead><tr><th>Account</th><th style="width:170px">Debit</th><th style="width:170px">Credit</th></tr></thead>
                <tbody>
                @for ($i = 0; $i < 6; $i++)
                    <tr>
                        <td><select name="rows[{{ $i }}][account]" class="form-select"><option value="">-</option>
                            @foreach ($accounts as $c => $label)<option value="{{ $c }}" @selected(old("rows.$i.account") === (string) $c)>{{ $label }}</option>@endforeach</select></td>
                        <td><input type="number" step="0.01" min="0" name="rows[{{ $i }}][debit]" value="{{ old("rows.$i.debit") }}" class="form-control jd"></td>
                        <td><input type="number" step="0.01" min="0" name="rows[{{ $i }}][credit]" value="{{ old("rows.$i.credit") }}" class="form-control jc"></td>
                    </tr>
                @endfor
                </tbody>
                <tfoot><tr><td class="text-end fw-bold">Total</td><td class="fw-bold" id="td">0.00</td><td class="fw-bold" id="tc">0.00</td></tr>
                    <tr><td class="text-end">Difference</td><td colspan="2" id="diff" class="fw-bold">0.00</td></tr></tfoot>
            </table>
        </div>
        <div class="text-secondary small">Cash/bank/bKash, Inventory, Reseller wallet, Payable account e journal hoy na (oigulo Income, Expense, Purchase, Bandwidth theke auto). Debit = Credit hote hobe.</div>
    </div>
    <div class="card-footer text-end">
        <a href="{{ route('accounts.journal') }}" class="btn btn-link">Cancel</a>
        <button class="btn btn-primary">Save journal</button>
    </div>
</form>
<script>
(function () {
    var t = document.getElementById('jl');
    function calc() {
        var d = 0, c = 0;
        t.querySelectorAll('.jd').forEach(function (i) { d += parseFloat(i.value) || 0; });
        t.querySelectorAll('.jc').forEach(function (i) { c += parseFloat(i.value) || 0; });
        document.getElementById('td').textContent = d.toFixed(2); document.getElementById('tc').textContent = c.toFixed(2);
        var df = document.getElementById('diff'); df.textContent = (d - c).toFixed(2); df.className = 'fw-bold ' + (Math.abs(d - c) < 0.005 ? 'text-green' : 'text-red');
    }
    t.addEventListener('input', calc); calc();
})();
</script>
@endsection

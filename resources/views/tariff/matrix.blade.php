@extends('layouts.admin')
@section('pretitle', 'MAC reseller')
@section('title', 'Tariff config')
@section('content')
<form method="POST" action="{{ route('reseller-tariffs.save') }}" class="card">
    @csrf
    <div class="card-header">
        <h3 class="card-title">Reseller × package monthly rate</h3>
        <div class="card-actions d-flex gap-2 align-items-center">
            <input type="number" id="pct" value="100" min="1" max="200" class="form-control form-control-sm" style="width:80px" title="Package price er koto %">
            <button type="button" class="btn btn-sm btn-navy" id="fill">Faka ghor bhoro (price × %)</button>
        </div>
    </div>
    <div class="card-body border-bottom text-secondary small">
        Faka ghor <b>ager moto</b> thakbe (kono tariff muchbe na). Rate bodle <b>porer daily charge</b> theke notun rate lagbe. Reseller er tariff nai emon package e client add kora jabe na.
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr><th>Package</th><th class="text-end">Price</th>@foreach ($resellers as $r)<th style="min-width:110px">{{ $r->name }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach ($packages as $p)
                <tr>
                    <td class="fw-bold">{{ $p->name }} <span class="text-secondary fw-normal">{{ $p->download_mbps }}M</span></td>
                    <td class="text-end">{{ number_format($p->price) }}</td>
                    @foreach ($resellers as $r)
                        <td><input type="number" step="0.01" min="0" name="rate[{{ $r->id }}][{{ $p->id }}]" value="{{ $rates[$r->id . '-' . $p->id] ?? '' }}" data-price="{{ $p->price }}" class="form-control form-control-sm rate"></td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer text-end"><button class="btn btn-primary">Save tariff</button></div>
</form>
<script>
document.getElementById('fill').addEventListener('click', function () {
    var pct = parseFloat(document.getElementById('pct').value) || 100;
    document.querySelectorAll('.rate').forEach(function (i) { if (i.value === '') i.value = (parseFloat(i.dataset.price) * pct / 100).toFixed(2); });
});
</script>
@endsection
EOFcat > resources/views/tariff/matrix.blade.php <<'EOF'
@extends('layouts.admin')
@section('pretitle', 'MAC reseller')
@section('title', 'Tariff config')
@section('content')
<form method="POST" action="{{ route('reseller-tariffs.save') }}" class="card">
    @csrf
    <div class="card-header">
        <h3 class="card-title">Reseller × package monthly rate</h3>
        <div class="card-actions d-flex gap-2 align-items-center">
            <input type="number" id="pct" value="100" min="1" max="200" class="form-control form-control-sm" style="width:80px" title="Package price er koto %">
            <button type="button" class="btn btn-sm btn-navy" id="fill">Faka ghor bhoro (price × %)</button>
        </div>
    </div>
    <div class="card-body border-bottom text-secondary small">
        Faka ghor <b>ager moto</b> thakbe (kono tariff muchbe na). Rate bodle <b>porer daily charge</b> theke notun rate lagbe. Reseller er tariff nai emon package e client add kora jabe na.
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr><th>Package</th><th class="text-end">Price</th>@foreach ($resellers as $r)<th style="min-width:110px">{{ $r->name }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach ($packages as $p)
                <tr>
                    <td class="fw-bold">{{ $p->name }} <span class="text-secondary fw-normal">{{ $p->download_mbps }}M</span></td>
                    <td class="text-end">{{ number_format($p->price) }}</td>
                    @foreach ($resellers as $r)
                        <td><input type="number" step="0.01" min="0" name="rate[{{ $r->id }}][{{ $p->id }}]" value="{{ $rates[$r->id . '-' . $p->id] ?? '' }}" data-price="{{ $p->price }}" class="form-control form-control-sm rate"></td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer text-end"><button class="btn btn-primary">Save tariff</button></div>
</form>
<script>
document.getElementById('fill').addEventListener('click', function () {
    var pct = parseFloat(document.getElementById('pct').value) || 100;
    document.querySelectorAll('.rate').forEach(function (i) { if (i.value === '') i.value = (parseFloat(i.dataset.price) * pct / 100).toFixed(2); });
});
</script>
@endsection

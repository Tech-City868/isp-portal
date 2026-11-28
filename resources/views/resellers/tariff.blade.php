@extends('layouts.admin')
@section('pretitle', 'MAC reseller')
@section('title', 'Tariff config: ' . $reseller->name)
@section('actions')
    <a href="{{ route('resellers.show', $reseller) }}" class="btn">&larr; Back</a>
@endsection
@section('content')
<form method="POST" action="{{ route('resellers.tariff.update', $reseller) }}" class="card">
    @csrf
    <div class="card-body border-bottom">
        <div class="text-secondary">
            Protita package er <b>monthly rate</b> dao. Daily charge = monthly rate ÷ mash er din (ei mashe {{ now()->daysInMonth }} din).
            Faka rakhle ei package ei reseller dite parbe na.
        </div>
        @if ($errors->any())
            <div class="alert alert-danger mt-3 mb-0" role="alert">{{ $errors->first() }}</div>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Package</th><th>Retail price</th><th style="width:220px">Reseller monthly rate (৳)</th><th class="text-end">Daily charge</th></tr></thead>
            <tbody>
            @foreach ($packages as $p)
                @php $rate = old("rates.{$p->id}", $rates[$p->id] ?? ''); @endphp
                <tr>
                    <td class="fw-bold">{{ $p->name }} <span class="text-secondary fw-normal">({{ $p->download_mbps }}M)</span></td>
                    <td>৳ {{ number_format($p->price) }}</td>
                    <td><input type="number" step="0.01" min="0" name="rates[{{ $p->id }}]" value="{{ $rate }}" class="form-control" placeholder="faka = nai"></td>
                    <td class="text-end">{{ $rate !== '' ? '৳ ' . number_format((float) $rate / now()->daysInMonth, 2) : '-' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer text-end"><button class="btn btn-primary">Save tariff</button></div>
</form>
@endsection

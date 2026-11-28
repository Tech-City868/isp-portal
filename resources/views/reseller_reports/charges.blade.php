@extends('layouts.admin')
@section('pretitle', 'MAC reseller')
@section('title', 'Daily charges')
@section('content')
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap gap-3 align-items-end justify-content-between">
        <form method="GET" class="d-flex gap-2 align-items-end">
            <div><label class="form-label">Date</label><input type="date" name="date" value="{{ $date }}" class="form-control"></div>
            <button class="btn btn-outline-secondary">Show</button>
        </form>
        <form method="POST" action="{{ route('reseller-charges.run') }}" onsubmit="return confirm('{{ $date }} er daily charge ekhon chalabe? (Age charge hoye thakle abar katbe na)')">
            @csrf
            <input type="hidden" name="date" value="{{ $date }}">
            <button class="btn btn-primary">Run charge for {{ $date }}</button>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-header"><h3 class="card-title">Reseller wise charge: {{ \Illuminate\Support\Carbon::parse($date)->format('d M Y') }}</h3>
        <div class="card-actions"><b>Total ৳ {{ number_format($rows->sum('total'), 2) }}</b> · {{ number_format($rows->sum('users')) }} users</div></div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Reseller</th><th>Users charged</th><th class="text-end">Charge</th><th class="text-end">Balance now</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td class="fw-bold"><a href="{{ route('resellers.show', $r->id) }}" class="text-reset">{{ $r->name }}</a></td>
                    <td>{{ number_format($r->users) }}</td>
                    <td class="text-end text-red">৳ {{ number_format($r->total, 2) }}</td>
                    <td class="text-end {{ $r->balance < 0 ? 'text-red' : 'text-green' }} fw-bold">৳ {{ number_format($r->balance, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-secondary py-4">Ei date e kono charge hoyni.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

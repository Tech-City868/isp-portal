@extends('layouts.admin')
@section('pretitle', 'MikroTik server')
@section('title', 'Import #' . $batch->id . ' (' . $batch->filename . ')')
@section('actions')
    <a href="{{ $batch->kind === 'csv' ? route('import.csv') : route('import.mikrotik') }}" class="btn">&larr; Back</a>
@endsection
@section('content')
@if ($batch->status === 'new')
<div class="row g-2 mb-3">
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Total rows" :value="number_format($batch->total)" color="cyan" icon="users" caption="File e paoa gese" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Already exists" :value="number_format($exist)" color="slate" icon="user-check" caption="Skip hobe (same PPPoE ID)" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Problem" :value="number_format($problems)" color="red" icon="alert" caption="Username/password nai" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Package group" :value="number_format(count($keys))" color="purple" icon="package" caption="Niche map koro" /></div>
</div>
<form method="POST" action="{{ route('import.run', $batch->id) }}" class="card mb-3">
    @csrf
    <div class="card-header"><h3 class="card-title">Package mapping</h3></div>
    <div class="table-responsive"><table class="table card-table table-vcenter table-compact">
        <thead><tr><th>{{ $batch->kind === 'csv' ? 'File e package' : 'Router profile' }}</th><th class="text-end">Clients</th><th style="width:320px">Portal package</th></tr></thead>
        <tbody>
        @foreach ($keys as $k => $n)
            <tr>
                <td class="fw-bold">{{ $k !== '' ? $k : '(faka)' }}<input type="hidden" name="keys[]" value="{{ $k }}"></td>
                <td class="text-end">{{ $n }}</td>
                <td><select name="pkgs[]" class="form-select form-select-sm">
                    <option value="">Skip (import korbe na)</option>
                    @foreach ($packages as $p)<option value="{{ $p->id }}" @selected(($guess[$k] ?? null) === (int) $p->id)>{{ $p->name }} (৳{{ number_format($p->price) }})</option>@endforeach
                </select></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="card-body border-top">
        <div class="row g-3 align-items-end">
            <div class="col-md-4"><label class="form-label">Default server (router)</label>
                <select name="router" class="form-select"><option value="">-</option>@foreach ($servers as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach</select></div>
            <div class="col-md-8"><label class="form-check mb-0"><input type="checkbox" name="generate_bill" value="1" class="form-check-input"><span class="form-check-label">Active client der ei mashe er bill toiri koro (purono client import e tick dio na)</span></label></div>
        </div>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center">
        <span class="text-secondary small">Import er age <a href="{{ route('mikrotik.backup') }}">Backup now</a> kore nao. Boro file hole kichu minute lagte pare, page bondho koro na.</span>
        <button class="btn btn-primary" onclick="return confirm('Import shuru korbe?')">Import {{ number_format($batch->total) }} rows</button>
    </div>
</form>
<div class="card">
    <div class="card-header"><h3 class="card-title">Prothom {{ count($sample) }} ta row</h3></div>
    <div class="table-responsive"><table class="table card-table table-vcenter table-compact">
        <thead><tr><th>Username</th><th>Name</th><th>Phone</th><th>Package/Profile</th><th>MAC</th><th>Status</th></tr></thead>
        <tbody>@foreach ($sample as $x)
            <tr><td class="fw-bold">{{ $x['username'] ?? '' }}</td><td>{{ $x['name'] ?? '' }}</td><td>{{ $x['phone'] ?? '' }}</td><td>{{ $x['pkg_key'] ?? '' }}</td><td>{{ $x['mac'] ?? '' }}</td>
                <td>{!! ! empty($x['disabled']) ? '<span class="badge bg-red-lt">Suspended</span>' : '<span class="badge bg-green-lt">Active</span>' !!}</td></tr>
        @endforeach</tbody>
    </table></div>
</div>
@else
<div class="row g-2 mb-3">
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Total" :value="number_format($batch->total)" color="cyan" icon="users" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Toiri hoyeche" :value="number_format($batch->created)" color="teal" icon="user-plus" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Skip" :value="number_format($batch->skipped)" color="slate" icon="user-check" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Fail" :value="number_format($batch->failed)" color="red" icon="alert" /></div>
</div>
<div class="card">
    <div class="card-header"><h3 class="card-title">Skip / fail hoa row ({{ count($bad) }})</h3></div>
    <div class="table-responsive"><table class="table card-table table-vcenter table-compact">
        <thead><tr><th>Row</th><th>Username</th><th>Name</th><th>Status</th><th>Karon</th></tr></thead>
        <tbody>@forelse ($bad as $r) @php $x = json_decode($r->data, true) ?: []; @endphp
            <tr><td>{{ $r->row_no }}</td><td>{{ $x['username'] ?? '' }}</td><td>{{ $x['name'] ?? '' }}</td>
                <td><span class="badge {{ $r->status === 'failed' ? 'bg-red-lt' : 'bg-yellow-lt' }}">{{ ucfirst($r->status) }}</span></td><td class="wrap">{{ $r->message }}</td></tr>
        @empty
            <tr><td colspan="5" class="text-center text-secondary py-4">Shob row thik moto import hoyeche.</td></tr>
        @endforelse</tbody>
    </table></div>
    <div class="card-footer text-secondary small">Imported client der <a href="{{ route('invoices.index') }}">Billing</a> e bill lagle "Generate invoices" chapo. Package map na howa row gulo abar import korte notun file upload koro.</div>
</div>
@endif
@endsection

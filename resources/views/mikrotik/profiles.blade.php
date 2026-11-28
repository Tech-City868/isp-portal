@extends('layouts.admin')
@section('pretitle', 'MikroTik server')
@section('title', 'Package profile')
@section('actions')
    <a href="{{ route('mikrotik.servers') }}" class="btn">&larr; Server</a>
@endsection
@section('content')
<div class="card mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label">Router er profile list dekho</label>
            <select name="server" class="form-select"><option value="">-</option>
                @foreach ($servers as $s)<option value="{{ $s->id }}" @selected($server && $server->id == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
        <div class="col-auto"><button class="btn btn-outline-secondary">Load</button></div>
    </form>
    @if ($err)<div class="text-red small mt-2">{{ $err }}</div>@endif
    <div class="text-secondary small mt-2">Package er router profile nam faka rakhle <b>package nam-i</b> profile nam hishabe dhora hoy, ar router e na thakle auto toiri hoy (template theke copy + rate limit).
        Router e alada nam e profile thakle (jemon <code>Family-700-30M</code>) ekhane likhe dao, tahole notun profile toiri hobe na.</div>
</div></div>
<form method="POST" action="{{ route('mikrotik.profiles.save') }}" class="card">
    @csrf
    <div class="table-responsive"><table class="table card-table table-vcenter table-compact">
        <thead><tr><th>Package</th><th>Speed</th><th>Price</th><th style="width:320px">Router profile</th>@if ($server)<th>Router e</th>@endif</tr></thead>
        <tbody>
        @foreach ($packages as $p)
            @php $name = trim((string) $p->mikrotik_profile) !== '' ? $p->mikrotik_profile : $p->name; @endphp
            <tr>
                <td class="fw-bold">{{ $p->name }}</td><td>{{ $p->upload_mbps }}M/{{ $p->download_mbps }}M</td><td>৳{{ number_format($p->price) }}</td>
                <td><input name="profile[{{ $p->id }}]" value="{{ $p->mikrotik_profile }}" list="rp" class="form-control form-control-sm" placeholder="{{ $p->name }}"></td>
                @if ($server)<td>{!! in_array($name, $router, true) ? '<span class="badge bg-green-lt">Ache</span>' : '<span class="badge bg-yellow-lt">Nai (auto toiri hobe)</span>' !!}</td>@endif
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <datalist id="rp">@foreach ($router as $r)<option value="{{ $r }}">@endforeach</datalist>
    <div class="card-footer text-end"><button class="btn btn-primary">Save</button></div>
</form>
@endsection

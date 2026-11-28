@extends('layouts.admin')
@section('pretitle', 'MikroTik server')
@section('title', 'Router script: ' . $s->name)
@section('actions')
    <a href="{{ route('mikrotik.servers') }}" class="btn">&larr; Back</a>
@endsection
@section('content')
<div class="row row-cards"><div class="col-lg-9">
    @if (! config('isp.radius_ip'))
        <div class="alert alert-warning" role="alert"><code>.env</code> e <code>ISP_RADIUS_IP=portal_server_er_public_ip</code> dao (nam purono, kintu eta ekhon portal server er IP), tarpor <code>php artisan optimize:clear</code>. Ekhon <b>YOUR_SERVER_IP</b> likha ache.</div>
    @endif
    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">Router er Terminal e paste koro (API user + firewall)</h3><div class="card-actions"><button class="btn btn-sm btn-navy" type="button" onclick="cp('s0')">Copy</button></div></div>
        <div class="card-body"><textarea id="s0" rows="4" class="form-control font-monospace" readonly>{{ $api }}</textarea>
            <div class="text-secondary small mt-2">
                <b>EKTA_STRONG_PASSWORD</b> bodle strong password dao, oi password Server page e boshao. <code>address=</code> e shudhu portal server er IP allow thake.
                Policy te <b>sensitive</b> lagbe (na hole router theke user import e password ashe na), <b>write</b> lagbe (user toiri/disable korte).<br>
                Ekhon portal ei IP theke API te dhuke: <b>{{ $ip }}</b>. PC theke test korle PC r public IP (<code>curl ifconfig.me</code>) dao, VPS e gele VPS IP.
            </div></div>
    </div>
    <div class="card"><div class="card-body text-secondary">
        <b>Sotorkota:</b> plain API ({{ $s->api_port }}) te password internet diye clear text e jay. <b>API-SSL (8729)</b> ba shudhu portal server IP allow kora firewall use koro.
        FreeRADIUS ar lagbe na: portal router e <code>/ppp secret</code> shorashori toiri/update kore.
    </div></div>
</div></div>
<script>function cp(id){var t=document.getElementById(id);t.select();navigator.clipboard?navigator.clipboard.writeText(t.value):document.execCommand('copy');}</script>
@endsection

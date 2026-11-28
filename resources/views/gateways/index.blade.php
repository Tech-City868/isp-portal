@extends('layouts.admin')
@section('pretitle', 'System')
@section('title', 'Payment gateways')
@section('content')
@php
    $label = ['app_key' => 'App Key (X-APP-Key)', 'app_secret' => 'App Secret', 'username' => 'Username', 'password' => 'Password',
              'merchant_id' => 'Merchant ID', 'merchant_number' => 'Merchant number', 'pg_public_key' => 'Nagad PG public key', 'merchant_private_key' => 'Merchant private key'];
    $long = ['pg_public_key', 'merchant_private_key'];
    $mode = old('mode', $row->mode ?? 'sandbox');
    $enabled = (string) old('is_enabled', ($row->is_enabled ?? false) ? '1' : '0');
@endphp
<div class="row row-cards">
    <div class="col-lg-3">
        <div class="list-group">
            <a href="{{ route('gateways.index', 'bkash') }}" class="list-group-item list-group-item-action {{ $gateway === 'bkash' ? 'active' : '' }}">bKash</a>
            <a href="{{ route('gateways.index', 'nagad') }}" class="list-group-item list-group-item-action {{ $gateway === 'nagad' ? 'active' : '' }}">Nagad</a>
            @foreach (['SSLCommerz', 'aamarPay', 'shurjoPay', 'Rocket'] as $n)<span class="list-group-item text-secondary">{{ $n }} <span class="badge bg-secondary-lt ms-1">soon</span></span>@endforeach
        </div>
    </div>
    <div class="col-lg-9">
        <form method="POST" action="{{ route('gateways.save', $gateway) }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">{{ $gateway === 'bkash' ? 'bKash' : 'Nagad' }} Payment Gateway Settings</h3>
                <div class="card-actions"><span class="badge {{ ($row->is_enabled ?? false) ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ ($row->is_enabled ?? false) ? 'Enabled' : 'Disabled' }}</span></div></div>
            <div class="card-body">
                @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Gateway type</label>
                        <input class="form-control" value="{{ $gateway === 'bkash' ? 'bKash Checkout API (Tokenized, redirect)' : 'Nagad Checkout API (PGW)' }}" disabled></div>
                    <div class="col-md-6"><label class="form-label">Mode</label>
                        <div class="d-flex gap-4 pt-2">
                            <label class="form-check"><input type="radio" name="mode" value="sandbox" class="form-check-input" @checked($mode === 'sandbox')><span class="form-check-label">Sandbox</span></label>
                            <label class="form-check"><input type="radio" name="mode" value="live" class="form-check-input" @checked($mode === 'live')><span class="form-check-label">Live</span></label>
                        </div></div>
                    @foreach ($fields as $f)
                        <div class="{{ in_array($f, $long, true) ? 'col-12' : 'col-md-6' }}"><label class="form-label">{{ $label[$f] }}</label>
                            @if (in_array($f, $long, true))
                                <textarea name="{{ $f }}" rows="3" class="form-control font-monospace" placeholder="{{ in_array($f, $saved, true) ? 'Saved. Faka rakhle ager ta thakbe' : 'Key paste koro' }}"></textarea>
                            @else
                                <input type="password" name="{{ $f }}" class="form-control" autocomplete="new-password" placeholder="{{ in_array($f, $saved, true) ? 'Saved. Faka rakhle ager ta thakbe' : '' }}">
                            @endif
                            @if (in_array($f, $saved, true))<div class="form-hint text-green">Saved ✓</div>@endif</div>
                    @endforeach
                    <div class="col-md-4"><label class="form-label">Status</label>
                        <div class="d-flex gap-4 pt-2">
                            <label class="form-check"><input type="radio" name="is_enabled" value="1" class="form-check-input" @checked($enabled === '1')><span class="form-check-label">Enabled</span></label>
                            <label class="form-check"><input type="radio" name="is_enabled" value="0" class="form-check-input" @checked($enabled === '0')><span class="form-check-label">Disabled</span></label>
                        </div></div>
                    <div class="col-md-4"><label class="form-label">Activation date</label><input type="date" name="activation_date" value="{{ old('activation_date', $row->activation_date ?? today()->toDateString()) }}" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Expiry date (optional)</label><input type="date" name="expiry_date" value="{{ old('expiry_date', $row->expiry_date ?? '') }}" class="form-control"></div>
                    <div class="col-12"><label class="form-label">Applicable for</label>
                        <div class="d-flex gap-4">
                            <label class="form-check"><input type="checkbox" name="for_customer" value="1" class="form-check-input" @checked(old('for_customer', $row->for_customer ?? true))><span class="form-check-label">Customer (portal)</span></label>
                            <label class="form-check"><input type="checkbox" name="for_reseller" value="1" class="form-check-input" @checked(old('for_reseller', $row->for_reseller ?? true))><span class="form-check-label">Reseller / POP (portal)</span></label>
                        </div></div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between">
                <button type="submit" form="test-form" class="btn btn-outline-primary">Test connection</button>
                <button class="btn btn-primary">Save or Update</button>
            </div>
        </form>
        <form method="POST" action="{{ route('gateways.test', $gateway) }}" id="test-form">@csrf</form>

        <div class="card mt-3"><div class="card-header"><h3 class="card-title">{{ ucfirst($gateway) }} e whitelist korar URL</h3></div>
            <div class="card-body"><div class="text-secondary small mb-2">Customer payment korar por {{ $gateway === 'bkash' ? 'bKash' : 'Nagad' }} tomar site er ei URL e fire pathay. {{ $gateway === 'bkash' ? 'bKash' : 'Nagad' }} er merchant support ke ei duita URL dite hobe (whitelist). HTTPS domain lagbe.</div>
                @if (str_contains(config('app.url'), 'localhost') || str_contains(request()->getHost(), 'localhost'))<div class="alert alert-warning py-2 small">Ekhon localhost dekhacche. VPS e domain e gele <code>.env</code> e <code>APP_URL=https://tomardomain.com</code> dile real URL dekhabe. Tokhon-i bKash ke dao.</div>@endif
                <div class="font-monospace small">{{ route($gateway === 'bkash' ? 'my.bkash.callback' : 'my.nagad.callback') }}<br>{{ route($gateway === 'bkash' ? 'reseller.bkash.callback' : 'reseller.nagad.callback') }}</div></div></div>
    </div>
</div>
@endsection

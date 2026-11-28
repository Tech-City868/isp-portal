@extends('layouts.admin')
@section('pretitle', 'Accounting')
@section('title', 'Accounting dashboard')
@section('content')
<div class="row g-2 mb-3">
    <div class="col-6 col-lg"><x-tile size="sm" label="Revenue (this month)" :value="'৳ ' . number_format($pl['revenue'])" color="cyan" icon="trending-up" caption="Bill + reseller bill + income" /></div>
    <div class="col-6 col-lg"><x-tile size="sm" label="Expense (this month)" :value="'৳ ' . number_format($pl['expense'])" color="teal" icon="trending-down" caption="Total expense" :href="route('accounts.history', 'expense')" /></div>
    <div class="col-6 col-lg"><x-tile size="sm" label="Profit (this month)" :value="'৳ ' . number_format($pl['profit'])" :color="$pl['profit'] >= 0 ? 'purple' : 'red'" icon="chart" caption="Revenue - expense" :href="route('accounts.profit-loss')" /></div>
    <div class="col-6 col-lg"><x-tile size="sm" label="Cash balance" :value="'৳ ' . number_format($balances['cash'])" color="slate" icon="wallet" caption="Opening + received - paid" :href="route('accounts.cash-book')" /></div>
    <div class="col-6 col-lg"><x-tile size="sm" label="All balance" :value="'৳ ' . number_format($total)" color="cyan" icon="credit-card" caption="Cash + mobile banking + bank" :href="route('accounts.balances')" /></div>
</div>
<div class="row g-3">
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header justify-content-center"><h3 class="card-title fs-3 fw-bold">Revenue (last 6 months)</h3></div>
        <div class="card-body"><x-bars :series="$revSeries" :money="true" :height="190" /></div>
    </div></div>
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header justify-content-center"><h3 class="card-title fs-3 fw-bold">Expense (last 6 months)</h3></div>
        <div class="card-body"><x-bars :series="$expSeries" :money="true" :height="190" /></div>
    </div></div>
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header justify-content-center"><h3 class="card-title fs-3 fw-bold">Expense by category (this month)</h3></div>
        <div class="card-body">
            @if (count($expCats))<x-bars :series="$expCats" :money="true" :height="190" />@else<div class="text-secondary text-center py-4">Ei mashe kono expense nai.</div>@endif
        </div>
    </div></div>
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header"><h3 class="card-title">Balance by method</h3></div>
        <div class="list-group list-group-flush">
            @foreach ($balances as $m => $b)
                <div class="list-group-item d-flex justify-content-between"><span>{{ ucfirst($m) }}</span><b class="{{ $b < 0 ? 'text-red' : '' }}">৳ {{ number_format($b, 2) }}</b></div>
            @endforeach
        </div>
    </div></div>
</div>
@endsection

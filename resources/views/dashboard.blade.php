@extends('layouts.admin')
@section('pretitle', 'Admin panel')
@section('title', 'Dashboard')
@section('actions')
    <a href="{{ route('accounts.dashboard') }}" class="btn btn-navy d-none d-sm-inline-flex"><x-icon name="calculator" /> Accounting dashboard</a>
    <a href="{{ route('customers.create') }}" class="btn btn-primary d-none d-sm-inline-flex"><x-icon name="plus" /> New client</a>
@endsection
@section('content')
@php $colors = ['cyan', 'teal', 'purple', 'slate']; @endphp
<div class="row g-3">
    <div class="col-sm-6 col-xl-3"><x-tile label="Total client" :value="number_format($c->total)" color="cyan" icon="users" caption="Direct clients at present" :href="route('customers.index')" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Running clients" :value="number_format($c->active)" color="teal" icon="user-check" caption="Clients with active status" :href="route('customers.index', ['status' => 'active'])" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Blocked clients" :value="number_format($c->blocked)" color="purple" icon="ban" caption="Suspended clients" :href="route('customers.index', ['status' => 'suspended'])" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Left clients" :value="number_format($c->left_c)" color="slate" icon="user-x" caption="Disconnected clients" :href="route('customers.index', ['status' => 'disconnected'])" /></div>

    <div class="col-sm-6 col-xl-3"><x-tile label="New client" :value="number_format($c->new_month)" color="cyan" icon="user-plus" caption="Monthly number of new clients" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Renewed clients" :value="number_format($renewed)" color="teal" icon="refresh" caption="Paid this month" :href="route('payments.index')" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Bill date expire" :value="number_format($c->expired)" color="purple" icon="calendar" caption="Active clients whose date expired" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Online clients" :value="number_format($onlineNow)" color="slate" icon="wifi" caption="Direct + reseller, connected now" :href="route('online.index')" /></div>

    <div class="col-sm-6 col-xl-3"><x-tile label="Billing clients" :value="number_format($inv->billing)" color="cyan" icon="file-text" caption="Bill generated this month" :href="route('invoices.index')" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Paid clients" :value="number_format($inv->paid)" color="teal" icon="file-check" caption="Fully paid" :href="route('invoices.index', ['status' => 'paid'])" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Partially paid" :value="number_format($inv->partial)" color="purple" icon="credit-card" caption="Partially paid" :href="route('invoices.index', ['status' => 'partial'])" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Unpaid clients" :value="number_format($inv->unpaid)" color="slate" icon="alert" caption="Fully unpaid" :href="route('invoices.index', ['status' => 'unpaid'])" /></div>

    <div class="col-sm-6 col-xl-3"><x-tile label="Collected today" :value="'৳ ' . number_format($collectedToday)" color="cyan" icon="wallet" caption="Today's collection" :href="route('payments.index')" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Collected bill" :value="'৳ ' . number_format($collectedMonth)" color="teal" icon="chart" caption="Current month total received amount" :href="route('payments.index')" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Total due" :value="'৳ ' . number_format($totalDue)" color="purple" icon="alert" caption="Total due bill of client" :href="route('invoices.index', ['status' => 'unpaid'])" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Reseller clients" :value="number_format($resellerClients)" color="slate" icon="wallet" :caption="'Reseller balance ৳ ' . number_format($resellerBalance)" :href="route('reseller-clients.index')" /></div>

    <div class="col-sm-6 col-xl-3"><x-tile label="Waiver clients" :value="number_format($x->waiver)" color="cyan" icon="ban" caption="Number of clients those are free/personal" :href="route('customers.index', ['waiver' => 'yes'])" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="VIP clients" :value="number_format($x->vip)" color="teal" icon="users" caption="Auto suspend hoy na" :href="route('customers.index', ['vip' => 'yes'])" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Unpaid extension" :value="number_format($x->extended)" color="purple" icon="clock" caption="Clients those are extended (grace)" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Left (this month)" :value="number_format($x->left_month)" color="slate" icon="user-x" caption="Clients left this month" :href="route('left-clients.index')" /></div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header justify-content-center"><h3 class="card-title fs-3 fw-bold">Monthly new client</h3></div>
            <div class="card-body"><x-bars :series="$newSeries" /></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header justify-content-center"><h3 class="card-title fs-3 fw-bold">Company performance (active client)</h3></div>
            <div class="card-body">
                <x-bars :series="$activeSeries" />
                <div class="text-secondary small mt-2 text-center">Mash er sheshe active (non-left) direct client, andaj (created date theke)</div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header justify-content-center"><h3 class="card-title fs-3 fw-bold">Monthly collection (৳)</h3></div>
            <div class="card-body"><x-bars :series="$paySeries" :money="true" /></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card panel-navy h-100">
            <div class="card-header"><h3 class="card-title">Top 20 unpaid client</h3></div>
            <div class="table-responsive" style="max-height: 330px; overflow-y: auto;">
                <table class="table card-table table-vcenter table-navy">
                    <thead><tr><th>User name</th><th>Mobile</th><th class="text-end">Bill amount</th><th class="text-end">Due amount</th></tr></thead>
                    <tbody>
                    @forelse ($topUnpaid as $u)
                        <tr>
                            <td><a href="{{ route('customers.edit', $u->id) }}" class="text-reset fw-bold">{{ $u->name }}</a></td>
                            <td>{{ $u->phone }}</td>
                            <td class="text-end">{{ number_format($u->billed, 2) }}</td>
                            <td class="text-end text-red">{{ number_format($u->due, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary py-4">Kono unpaid client nai.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

        <div class="col-sm-6 col-xl-3"><x-tile label="Pending tickets" :value="number_format($pendingTickets)" color="red" icon="ticket" caption="Open + in progress" :href="route('tickets.index')" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Open (new)" :value="number_format($tk->open_c)" color="orange" icon="ticket" caption="Notun ticket" :href="route('tickets.index', ['status' => 'open'])" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="In progress" :value="number_format($tk->prog)" color="cyan" icon="refresh" caption="Kaj cholche" :href="route('tickets.index', ['status' => 'in_progress'])" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Solved (this month)" :value="number_format($tk->solved)" color="teal" icon="check-circle" caption="Resolved ar closed" :href="route('tickets.history')" /></div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header justify-content-center"><h3 class="card-title fs-3 fw-bold">Zone wise problem occurrence</h3></div>
            <div class="card-body">
                @if (count($zoneProblems))<x-bars :series="$zoneProblems" :height="170" />@else<div class="text-secondary text-center py-4">Ei mashe kono data nai.</div>@endif
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header justify-content-center"><h3 class="card-title fs-3 fw-bold">Sub-zone wise problem occurrence</h3></div>
            <div class="card-body">
                @if (count($subZoneProblems))<x-bars :series="$subZoneProblems" :height="170" />@else<div class="text-secondary text-center py-4">Ei mashe kono data nai.</div>@endif
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header justify-content-center"><h3 class="card-title fs-3 fw-bold">Monthly problem occurrence</h3></div>
            <div class="card-body">
                @if (count($monthProblems))<x-bars :series="$monthProblems" :height="170" />@else<div class="text-secondary text-center py-4">Ei mashe kono data nai.</div>@endif
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header justify-content-center"><h3 class="card-title fs-3 fw-bold">Most problem solver (this month)</h3></div>
            <div class="card-body">
                @if (count($solvers))<x-bars :series="$solvers" :height="170" />@else<div class="text-secondary text-center py-4">Ei mashe kono data nai.</div>@endif
            </div>
        </div>
    </div>

    @foreach ($finance as $i => $f)
        <div class="col-sm-6 col-xl-3">
            <x-tile :label="$f['label']" :value="$f['value']" :color="$colors[$i % 4]" :icon="$f['icon']" :caption="$f['caption']" :href="$f['route'] ? route($f['route']) : null" />
        </div>
    @endforeach
</div>
@endsection

@extends('layouts.reseller')
@section('title', 'Dashboard')
@section('actions')
    <a href="{{ route('reseller.clients.create') }}" class="btn btn-primary"><x-icon name="plus" /> Add client</a>
@endsection
@section('content')
@if ($reseller->balance <= 0)
    <div class="alert alert-danger" role="alert">Tomar balance ৳ {{ number_format($reseller->balance, 2) }}, tai tomar user der block kora hoyeche. Fund add korle auto chalu hobe.</div>
@elseif ($daysLeft !== null && $daysLeft < 3)
    <div class="alert alert-warning" role="alert">Balance prai {{ $daysLeft }} din cover korbe. Fund add koro, nahole user block hobe.</div>
@endif

<div class="row g-3">
    <div class="col-sm-6 col-xl-3"><x-tile label="My balance" :value="'৳ ' . number_format($reseller->balance, 2)" :color="$reseller->balance >= 0 ? 'cyan' : 'red'" icon="wallet" caption="Add fund (bKash / Nagad)" :href="route('reseller.fund')" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Daily charge" :value="'৳ ' . number_format($dailyTotal, 2)" color="teal" icon="calendar" caption="Aj-er mot charge" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Balance lasts" :value="$daysLeft === null ? '-' : $daysLeft . ' day'" color="purple" icon="clock" caption="Ekhon-er balance e" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Online now" :value="number_format($online)" color="slate" icon="wifi" caption="Connected clients" /></div>

    <div class="col-sm-6 col-xl-3"><x-tile label="Monthly charged" :value="'৳ ' . number_format($monthlyCharged, 2)" color="cyan" icon="calendar" caption="Ei masher total charge" :href="route('reseller.ledger')" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Monthly tariff value" :value="'৳ ' . number_format($monthlyTariffTotal, 2)" color="teal" icon="wallet" caption="Active clients tariff" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="New this month" :value="number_format($newThisMonth)" color="purple" icon="user-plus" caption="Ei mashe notun client" :href="route('reseller.clients')" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Bill date expire" :value="number_format($counts->expired)" color="orange" icon="calendar" caption="Active clients whose date passed" :href="route('reseller.clients', ['expired' => 1])" /></div>

    <div class="col-sm-6 col-xl-3"><x-tile label="Total clients" :value="number_format($counts->total)" color="cyan" icon="users" caption="All clients" :href="route('reseller.clients')" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Running clients" :value="number_format($counts->active)" color="teal" icon="user-check" caption="Active" :href="route('reseller.clients', ['status' => 'active'])" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Suspended" :value="number_format($counts->suspended)" color="purple" icon="ban" :caption="'Low balance block: ' . $counts->blocked" :href="route('reseller.clients', ['status' => 'suspended'])" /></div>
    <div class="col-sm-6 col-xl-3"><x-tile label="Left clients" :value="number_format($counts->left_c)" color="slate" icon="user-x" caption="Admin ke left korechhe" :href="route('reseller.clients', ['status' => 'disconnected'])" /></div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header justify-content-center"><h3 class="card-title fs-3 fw-bold">Daily charge (last 14 days)</h3></div>
            <div class="card-body"><x-bars :series="$series" :money="true" :height="200" /></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header justify-content-center"><h3 class="card-title fs-3 fw-bold">Monthly new client (last 6 months)</h3></div>
            <div class="card-body"><x-bars :series="$monthlyNewSeries" :money="false" :height="200" /></div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">Top 20 due / expired clients</h3><div class="card-actions"><a href="{{ route('reseller.clients', ['expired' => 1]) }}">View expired</a></div></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Client / PPPoE</th><th>Phone</th><th>Expiry</th><th>Status</th><th class="text-end">Tariff Rate</th></tr></thead>
                    <tbody>
                    @forelse ($topDueClients as $dc)
                        @php $rateVal = $ratesMap[$dc->package_id] ?? ($dc->monthly_bill ?? 0); @endphp
                        <tr>
                            <td>
                                <div class="fw-bold">{{ $dc->name }}</div>
                                <div class="text-secondary small">{{ $dc->pppoe_username }}</div>
                            </td>
                            <td>{{ $dc->phone }}</td>
                            <td>{{ $dc->expiry_date ? $dc->expiry_date->format('d M Y') : '-' }}</td>
                            <td>
                                <span class="badge {{ $dc->status === 'suspended' ? 'bg-red-lt' : 'bg-orange-lt' }}">{{ ucfirst($dc->status) }}</span>
                            </td>
                            <td class="text-end fw-bold">৳ {{ number_format((float) $rateVal, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-4">Kono due ba expired client nai.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card panel-navy h-100">
            <div class="card-header"><h3 class="card-title">Notice</h3></div>
            <div class="list-group list-group-flush">
                @forelse ($notices as $n)
                    <div class="list-group-item">
                        <div class="fw-bold">{{ $n->title }}</div>
                        <div class="text-secondary small">{{ $n->created_at->format('d M Y') }}</div>
                        <div class="mt-1" style="white-space: pre-line">{{ $n->body }}</div>
                    </div>
                @empty
                    <div class="list-group-item text-secondary">Kono notice nai.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Recent balance history</h3><div class="card-actions"><a href="{{ route('reseller.ledger') }}">View all</a></div></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Date</th><th>Method</th><th>Note</th><th class="text-end">Amount</th><th class="text-end">Balance</th></tr></thead>
                    <tbody>
                    @forelse ($txns as $t)
                        <tr>
                            <td>{{ $t->created_at->format('d M Y, h:i A') }}</td>
                            <td>{{ $t->method === 'daily' ? 'Daily charge' : ucfirst($t->method) }}</td>
                            <td class="wrap">{{ $t->note ?: ($t->reference ?: '-') }}</td>
                            <td class="text-end {{ $t->type === 'credit' ? 'text-green' : 'text-red' }}">{{ $t->type === 'credit' ? '+' : '-' }}৳ {{ number_format($t->amount, 2) }}</td>
                            <td class="text-end fw-bold {{ $t->balance_after < 0 ? 'text-red' : '' }}">৳ {{ number_format($t->balance_after, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-4">Ekhono kono lenden nai.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12">
        <form method="POST" action="{{ route('reseller.password') }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">Password bodlao</h3></div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="row g-3">
                    <div class="col-md-4"><input type="password" name="current_password" class="form-control" placeholder="Ager password" required></div>
                    <div class="col-md-4"><input type="password" name="password" class="form-control" placeholder="Notun password (min 6)" required></div>
                    <div class="col-md-4"><input type="password" name="password_confirmation" class="form-control" placeholder="Notun password abar" required></div>
                </div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Save</button></div>
        </form>
    </div>
</div>
@endsection

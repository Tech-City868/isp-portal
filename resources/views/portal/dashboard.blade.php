@extends('layouts.customer')
@section('title', 'My Account')
@section('content')
<div class="row row-cards">
    <div class="col-12">
        <div class="card"><div class="card-body d-flex justify-content-between align-items-center">
            <div>
                <div class="subheader">Welcome</div>
                <div class="h2 mb-0">{{ $customer->name }}</div>
                <div class="text-secondary small">{{ $customer->customer_code }} · {{ $customer->pppoe_username }}</div>
            </div>
            <span class="badge {{ $customer->status === 'active' ? 'bg-green-lt' : 'bg-red-lt' }}">{{ ucfirst($customer->status) }}</span>
        </div></div>
    </div>

    <div class="col-md-6">
        <div class="card"><div class="card-body">
            <div class="subheader">Current package</div>
            <div class="h2 mb-1">{{ $customer->package->name ?? '-' }}</div>
            @if ($customer->package)
                <div class="text-secondary">{{ $customer->package->download_mbps }} Mbps · ৳ {{ number_format($customer->package->price) }}/month</div>
            @endif
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card {{ $dueTotal > 0 ? 'border-warning' : 'border-success' }}"><div class="card-body">
            <div class="subheader">Total due</div>
            <div class="h1 mb-0 {{ $dueTotal > 0 ? 'text-orange' : 'text-green' }}">৳ {{ number_format($dueTotal) }}</div>
            @if ($dueTotal <= 0)<div class="text-green small">Kono due nai. Dhonnobad!</div>@endif
        </div></div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Ei mashe usage</h3>
                <div class="card-actions"><span class="badge {{ $isOnline ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $isOnline ? 'Online' : 'Offline' }}</span></div>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col"><div class="subheader">Download</div><div class="h3 mb-0">{{ \App\Services\Usage::bytes($usageDown) }}</div></div>
                    <div class="col"><div class="subheader">Upload</div><div class="h3 mb-0">{{ \App\Services\Usage::bytes($usageUp) }}</div></div>
                    <div class="col"><div class="subheader">Total</div><div class="h3 mb-0">{{ \App\Services\Usage::bytes($usageDown + $usageUp) }}</div></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Bills</h3></div>
            <div class="list-group list-group-flush">
                @forelse ($invoices as $i)
                    @php $b = ['paid' => 'bg-green-lt', 'partial' => 'bg-yellow-lt', 'unpaid' => 'bg-red-lt'][$i->status]; @endphp
                    <a href="{{ route('my.invoice', $i->id) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span>{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $i->billing_month)->format('F Y') }}</span>
                        <span><span class="me-3">৳ {{ number_format($i->amount) }}</span><span class="badge {{ $b }}">{{ ucfirst($i->status) }}</span></span>
                    </a>
                @empty
                    <div class="list-group-item text-secondary">Ekhono kono bill nai.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Payment history</h3></div>
            <div class="list-group list-group-flush">
                @forelse ($payments as $p)
                    <div class="list-group-item d-flex justify-content-between">
                        <span>{{ $p->paid_at?->format('d M Y') }} · {{ ucfirst($p->method) }} {{ $p->trx_id }}</span>
                        <span class="text-green">৳ {{ number_format($p->amount) }}</span>
                    </div>
                @empty
                    <div class="list-group-item text-secondary">Ekhono kono payment nai.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Support ticket</h3></div>
            <div class="card-body border-bottom">
                <form method="POST" action="{{ route('my.tickets.store') }}">
                    @csrf
                    <div class="row g-2">
                        <div class="col-md-3">
                            <select name="category_id" class="form-select">
                                <option value="">Category</option>
                                @foreach ($ticketCats as $tc)<option value="{{ $tc->id }}">{{ $tc->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-4"><input name="subject" class="form-control" placeholder="Somoshya ki?" maxlength="200" required></div>
                        <div class="col-md-3"><input name="description" class="form-control" placeholder="Details (optional)" maxlength="2000"></div>
                        <div class="col-md-2"><button class="btn btn-primary w-100">Open ticket</button></div>
                    </div>
                </form>
            </div>
            <div class="list-group list-group-flush">
                @forelse ($tickets as $t)
                    @php $b = ['open' => 'bg-yellow-lt', 'in_progress' => 'bg-azure-lt', 'resolved' => 'bg-green-lt', 'closed' => 'bg-secondary-lt'][$t->status] ?? ''; @endphp
                    <a href="{{ route('my.tickets.show', $t->id) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><b>{{ $t->ticket_no }}</b> · {{ \Illuminate\Support\Str::limit($t->subject, 50) }}</span>
                        <span class="badge {{ $b }}">{{ str_replace('_', ' ', ucfirst($t->status)) }}</span>
                    </a>
                @empty
                    <div class="list-group-item text-secondary">Kono ticket nai.</div>
                @endforelse
            </div>
        </div>
    </div>

    @if ($packages->isNotEmpty())
    <div class="col-12">
        <form method="POST" action="{{ route('my.change-request') }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">Package change request</h3></div>
            <div class="card-body">
                @if ($pendingChange)
                    <div class="alert alert-warning mb-0">Tomar request pending: <b>{{ $pendingChange->newPackage->name ?? '' }}</b>. Amra shigroi jogajog korbo.</div>
                @else
                    <div class="row g-3">
                        <div class="col-md-5">
                            <select name="package_id" class="form-select" required>
                                <option value="">Notun package select koro</option>
                                @foreach ($packages as $p)
                                    @if ($p->id !== $customer->package_id)
                                        <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->download_mbps }} Mbps) · ৳{{ number_format($p->price) }}/month</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5"><input name="note" class="form-control" placeholder="Note (optional)" maxlength="255"></div>
                        <div class="col-md-2"><button class="btn btn-primary w-100">Request</button></div>
                    </div>
                @endif
            </div>
        </form>
    </div>
    @endif

    <div class="col-12">
        <form method="POST" action="{{ route('my.password') }}" class="card">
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

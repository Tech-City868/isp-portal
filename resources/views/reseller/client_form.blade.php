@extends('layouts.reseller')
@section('title', $client->exists ? 'Edit client' : 'Add client')
@section('content')
<div class="row"><div class="col-lg-8">
    <form method="POST" action="{{ $client->exists ? route('reseller.clients.update', $client) : route('reseller.clients.store') }}" class="card">
        @csrf
        @if ($client->exists) @method('PUT') @endif
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            @if (! $client->exists)
                <div class="alert alert-info">Client add korar din theke daily charge tomar balance theke katbe. Suspend thakleo charge katbe.</div>
            @endif
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Name</label>
                    <input name="name" value="{{ old('name', $client->name) }}" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">Phone</label>
                    <input name="phone" value="{{ old('phone', $client->phone) }}" class="form-control" required></div>
                <div class="col-12"><label class="form-label">Address</label>
                    <input name="address" value="{{ old('address', $client->address) }}" class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Bill / expiry date (optional)</label>
                    <input type="date" name="expiry_date" value="{{ old('expiry_date', optional($client->expiry_date)->toDateString()) }}" class="form-control">
                    <div class="form-hint">Date pare gele client auto suspend hobe. Notun date dile (renew) auto chalu hobe.</div></div>
                <div class="col-md-6"><label class="form-label">PPPoE username</label>
                    <input name="pppoe_username" value="{{ old('pppoe_username', $client->pppoe_username) }}" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">PPPoE password</label>
                    <input name="pppoe_password" value="{{ old('pppoe_password', $client->pppoe_password) }}" class="form-control" required></div>
                <div class="col-12"><label class="form-label">Package</label>
                    <select name="package_id" class="form-select" required>
                        <option value="">Select</option>
                        @foreach ($packages as $p)
                            @php $r = $rates[$p->id] ?? 0; @endphp
                            <option value="{{ $p->id }}" @selected(old('package_id', $client->package_id) == $p->id)>{{ $p->name }} · ৳{{ number_format($r) }}/month (daily ৳{{ number_format($r / now()->daysInMonth, 2) }})</option>
                        @endforeach
                    </select>
                    @if ($packages->isEmpty())
                        <div class="form-hint text-danger">Tomar jonno kono package tariff set kora nai. Admin er sathe jogajog koro.</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="card-footer text-end">
            <a href="{{ route('reseller.clients') }}" class="btn btn-link">Cancel</a>
            <button class="btn btn-primary">Save</button>
        </div>
    </form>
</div></div>
@endsection

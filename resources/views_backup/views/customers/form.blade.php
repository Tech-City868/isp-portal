@extends('layouts.admin')
@section('title', $customer->exists ? 'Edit customer' : 'New customer')
@section('content')
<form method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}"
      class="max-w-2xl bg-white rounded-xl border border-slate-200 p-5 space-y-4">
    @csrf
    @if ($customer->exists) @method('PUT') @endif
    @if ($errors->any())
        <div class="text-sm text-red-600 bg-red-50 rounded-lg px-3 py-2">{{ $errors->first() }}</div>
    @endif
    @php $f = 'w-full rounded-lg border border-slate-300 px-3 py-2'; @endphp
    <div class="grid sm:grid-cols-2 gap-3">
        <div><label class="block text-sm mb-1">Name</label>
            <input name="name" value="{{ old('name', $customer->name) }}" required class="{{ $f }}"></div>
        <div><label class="block text-sm mb-1">Phone</label>
            <input name="phone" value="{{ old('phone', $customer->phone) }}" required class="{{ $f }}"></div>
        <div><label class="block text-sm mb-1">Email (optional)</label>
            <input type="email" name="email" value="{{ old('email', $customer->email) }}" class="{{ $f }}"></div>
        <div><label class="block text-sm mb-1">Address</label>
            <input name="address" value="{{ old('address', $customer->address) }}" class="{{ $f }}"></div>
        <div><label class="block text-sm mb-1">PPPoE username</label>
            <input name="pppoe_username" value="{{ old('pppoe_username', $customer->pppoe_username) }}" required class="{{ $f }}"></div>
        <div><label class="block text-sm mb-1">PPPoE password</label>
            <input name="pppoe_password" value="{{ old('pppoe_password', $customer->pppoe_password) }}" required class="{{ $f }}"></div>
        <div><label class="block text-sm mb-1">Package</label>
            <select name="package_id" required class="{{ $f }}">
                <option value="">Select</option>
                @foreach ($packages as $p)
                    <option value="{{ $p->id }}" @selected(old('package_id', $customer->package_id) == $p->id)>{{ $p->name }} (৳{{ number_format($p->price) }})</option>
                @endforeach
            </select></div>
        <div><label class="block text-sm mb-1">Router</label>
            <select name="router" class="{{ $f }}">
                <option value="">-</option>
                @foreach (['Router 1', 'Router 2'] as $r)
                    <option value="{{ $r }}" @selected(old('router', $customer->router) === $r)>{{ $r }}</option>
                @endforeach
            </select></div>
        <div><label class="block text-sm mb-1">Connection date</label>
            <input type="date" name="connection_date" value="{{ old('connection_date', optional($customer->connection_date)->toDateString()) }}" class="{{ $f }}"></div>
        <div><label class="block text-sm mb-1">Expiry date</label>
            <input type="date" name="expiry_date" value="{{ old('expiry_date', optional($customer->expiry_date)->toDateString()) }}" class="{{ $f }}"></div>
        <div><label class="block text-sm mb-1">Status</label>
            <select name="status" class="{{ $f }}">
                @foreach (['active', 'suspended', 'disconnected'] as $s)
                    <option value="{{ $s }}" @selected(old('status', $customer->status) === $s)>{{ ucfirst($s) }}</option>
                @endforeach
            </select></div>
    </div>
    <div class="flex gap-2">
        <button class="px-4 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">Save</button>
        <a href="{{ route('customers.index') }}" class="px-4 py-2 rounded-lg border border-slate-300">Cancel</a>
    </div>
</form>
@if ($customer->exists)
<form method="POST" action="{{ route('customers.portal-password', $customer) }}" class="max-w-2xl mt-4 bg-white rounded-xl border border-slate-200 p-5 flex items-center justify-between gap-3"
      onsubmit="return confirm('Notun portal password toiri hobe, purono ta kaj korbe na. Continue?')">
    @csrf
    <div class="text-sm">
        <div class="font-medium">Customer panel login</div>
        <div class="text-slate-500">Login: phone ba PPPoE ID {{ $customer->portal_password ? '(password set ache)' : '(password ekhono set hoyni)' }}</div>
    </div>
    <button class="px-3 py-2 rounded-lg border border-slate-300 text-sm hover:bg-slate-50">Generate password</button>
</form>
@endif
@endsection

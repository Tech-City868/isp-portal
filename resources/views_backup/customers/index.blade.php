@extends('layouts.admin')
@section('title', 'Customers')
@section('content')
<div class="flex flex-wrap gap-2 justify-between items-center mb-4">
    <form method="GET" class="flex gap-2">
        <input name="q" value="{{ $q }}" placeholder="Name, phone, PPPoE ID" class="rounded-lg border border-slate-300 px-3 py-2 text-sm w-56">
        <select name="status" class="rounded-lg border border-slate-300 px-2 py-2 text-sm">
            <option value="">All</option>
            @foreach (['active', 'suspended', 'disconnected'] as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
        <button class="px-3 py-2 rounded-lg border border-slate-300 text-sm">Search</button>
    </form>
    <a href="{{ route('customers.create') }}" class="px-3 py-2 rounded-lg bg-indigo-600 text-white text-sm hover:bg-indigo-700">+ New customer</a>
</div>
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-slate-500 text-left">
            <tr><th class="px-4 py-2">Code</th><th class="px-4 py-2">Name</th><th class="px-4 py-2">Phone</th><th class="px-4 py-2">PPPoE ID</th><th class="px-4 py-2">Package</th><th class="px-4 py-2">Status</th><th class="px-4 py-2"></th></tr>
        </thead>
        <tbody>
        @forelse ($customers as $c)
            <tr class="border-t border-slate-100">
                <td class="px-4 py-2 text-slate-500">{{ $c->customer_code }}</td>
                <td class="px-4 py-2 font-medium">{{ $c->name }}</td>
                <td class="px-4 py-2">{{ $c->phone }}</td>
                <td class="px-4 py-2">{{ $c->pppoe_username }}</td>
                <td class="px-4 py-2">{{ $c->package->name ?? '-' }}</td>
                <td class="px-4 py-2">
                    <span class="px-2 py-0.5 rounded-lg text-xs {{ $c->status === 'active' ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700' }}">{{ ucfirst($c->status) }}</span>
                </td>
                <td class="px-4 py-2 text-right whitespace-nowrap">
                    <a href="{{ route('customers.edit', $c) }}" class="text-indigo-600 mr-3">Edit</a>
                    <form method="POST" action="{{ route('customers.toggle', $c) }}" class="inline">
                        @csrf
                        <button class="text-slate-600 hover:underline">{{ $c->status === 'active' ? 'Suspend' : 'Activate' }}</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-6 text-slate-500">Kono customer paoa jayni.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $customers->links() }}</div>
@endsection

@extends('layouts.admin')
@section('title', 'Payments')
@section('content')
<form method="GET" class="flex gap-2 mb-4">
    <input name="q" value="{{ $q }}" placeholder="Name, phone, PPPoE ID, TrxID" class="rounded-lg border border-slate-300 px-3 py-2 text-sm w-64">
    <button class="px-3 py-2 rounded-lg border border-slate-300 text-sm">Search</button>
</form>
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-slate-500 text-left">
            <tr><th class="px-4 py-2">Date</th><th class="px-4 py-2">Customer</th><th class="px-4 py-2">Invoice</th><th class="px-4 py-2">Method</th><th class="px-4 py-2">TrxID</th><th class="px-4 py-2">Amount</th><th class="px-4 py-2">Received by</th></tr>
        </thead>
        <tbody>
        @forelse ($payments as $p)
            <tr class="border-t border-slate-100">
                <td class="px-4 py-2">{{ $p->paid_at?->format('d M Y, h:i A') }}</td>
                <td class="px-4 py-2 font-medium">{{ $p->customer->name }} <span class="text-slate-400">({{ $p->customer->pppoe_username }})</span></td>
                <td class="px-4 py-2 text-slate-500">{{ $p->invoice->invoice_no ?? '-' }}</td>
                <td class="px-4 py-2">{{ ucfirst($p->method) }}</td>
                <td class="px-4 py-2">{{ $p->trx_id ?: '-' }}</td>
                <td class="px-4 py-2 text-green-600">৳ {{ number_format($p->amount) }}</td>
                <td class="px-4 py-2">{{ $p->received_by }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-6 text-slate-500">Ekhono kono payment nai.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $payments->links() }}</div>
@endsection

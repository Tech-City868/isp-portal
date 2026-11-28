@extends('layouts.admin')
@section('title', 'Billing')
@section('content')
<div class="flex flex-wrap gap-3 justify-between items-end mb-4">
    <form method="GET" class="flex flex-wrap gap-2">
        <input type="month" name="month" value="{{ $month }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <select name="status" class="rounded-lg border border-slate-300 px-2 py-2 text-sm">
            <option value="">All</option>
            @foreach (['unpaid', 'partial', 'paid'] as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
        <input name="q" value="{{ $q }}" placeholder="Name, phone, PPPoE ID" class="rounded-lg border border-slate-300 px-3 py-2 text-sm w-48">
        <button class="px-3 py-2 rounded-lg border border-slate-300 text-sm">Filter</button>
    </form>
    <form method="POST" action="{{ route('invoices.generate') }}">
        @csrf
        <input type="hidden" name="month" value="{{ $month }}">
        <button class="px-3 py-2 rounded-lg bg-indigo-600 text-white text-sm hover:bg-indigo-700">Generate invoices ({{ $month }})</button>
    </form>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
    <div class="bg-white rounded-xl border border-slate-200 p-4"><div class="text-xs text-slate-500">Invoices</div><div class="text-xl font-semibold">{{ number_format($totals->c) }}</div></div>
    <div class="bg-white rounded-xl border border-slate-200 p-4"><div class="text-xs text-slate-500">Billed</div><div class="text-xl font-semibold">৳ {{ number_format($totals->billed) }}</div></div>
    <div class="bg-white rounded-xl border border-slate-200 p-4"><div class="text-xs text-slate-500">Collected</div><div class="text-xl font-semibold text-green-600">৳ {{ number_format($totals->paid) }}</div></div>
    <div class="bg-white rounded-xl border border-slate-200 p-4"><div class="text-xs text-slate-500">Due</div><div class="text-xl font-semibold text-red-600">৳ {{ number_format($totals->billed - $totals->paid) }}</div></div>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-slate-500 text-left">
            <tr><th class="px-4 py-2">Invoice</th><th class="px-4 py-2">Customer</th><th class="px-4 py-2">Amount</th><th class="px-4 py-2">Paid</th><th class="px-4 py-2">Due date</th><th class="px-4 py-2">Status</th><th class="px-4 py-2"></th></tr>
        </thead>
        <tbody>
        @forelse ($invoices as $i)
            <tr class="border-t border-slate-100">
                <td class="px-4 py-2 text-slate-500">{{ $i->invoice_no }}</td>
                <td class="px-4 py-2 font-medium">{{ $i->customer->name }} <span class="text-slate-400">({{ $i->customer->pppoe_username }})</span></td>
                <td class="px-4 py-2">৳ {{ number_format($i->amount) }}</td>
                <td class="px-4 py-2">৳ {{ number_format($i->paid_amount) }}</td>
                <td class="px-4 py-2">{{ $i->due_date->format('d M Y') }}</td>
                <td class="px-4 py-2">
                    @php $c = ['paid' => 'bg-green-50 text-green-700', 'partial' => 'bg-amber-50 text-amber-700', 'unpaid' => 'bg-red-50 text-red-700'][$i->status]; @endphp
                    <span class="px-2 py-0.5 rounded-lg text-xs {{ $c }}">{{ ucfirst($i->status) }}</span>
                </td>
                <td class="px-4 py-2 text-right whitespace-nowrap">
                    <a href="{{ route('invoices.show', $i) }}" class="text-indigo-600">{{ $i->status === 'paid' ? 'View' : 'Collect' }}</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-6 text-slate-500">Ei mashe kono invoice nai. "Generate invoices" chapo.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $invoices->links() }}</div>
@endsection

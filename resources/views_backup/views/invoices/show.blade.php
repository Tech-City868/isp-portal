@extends('layouts.admin')
@section('title', 'Invoice ' . $invoice->invoice_no)
@section('content')
<div class="grid lg:grid-cols-2 gap-4 max-w-4xl">
    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-2 text-sm">
        <div class="text-lg font-semibold">{{ $invoice->invoice_no }}</div>
        <div><span class="text-slate-500">Customer:</span> {{ $invoice->customer->name }} ({{ $invoice->customer->pppoe_username }})</div>
        <div><span class="text-slate-500">Phone:</span> {{ $invoice->customer->phone }}</div>
        <div><span class="text-slate-500">Package:</span> {{ $invoice->customer->package->name ?? '-' }}</div>
        <div><span class="text-slate-500">Month:</span> {{ $invoice->billing_month }}</div>
        <div><span class="text-slate-500">Due date:</span> {{ $invoice->due_date->format('d M Y') }}</div>
        <div class="pt-2 border-t border-slate-100">
            <div>Amount: <b>৳ {{ number_format($invoice->amount) }}</b></div>
            <div>Paid: <b class="text-green-600">৳ {{ number_format($invoice->paid_amount) }}</b></div>
            <div>Due: <b class="text-red-600">৳ {{ number_format($invoice->due) }}</b></div>
            <div>Status: <b>{{ ucfirst($invoice->status) }}</b></div>
        </div>
        @if ($invoice->payments->count())
            <div class="pt-2 border-t border-slate-100">
                <div class="text-slate-500 mb-1">Payment history</div>
                @foreach ($invoice->payments as $p)
                    <div class="flex justify-between"><span>{{ $p->paid_at?->format('d M Y, h:i A') }} · {{ ucfirst($p->method) }} {{ $p->trx_id }}</span><span>৳ {{ number_format($p->amount) }}</span></div>
                @endforeach
            </div>
        @endif
    </div>

    @if ($invoice->due > 0)
    <form method="POST" action="{{ route('invoices.pay', $invoice) }}" class="bg-white rounded-xl border border-slate-200 p-5 space-y-4 self-start">
        @csrf
        <div class="font-medium">Payment receive</div>
        @if ($errors->any())
            <div class="text-sm text-red-600 bg-red-50 rounded-lg px-3 py-2">{{ $errors->first() }}</div>
        @endif
        <div>
            <label class="block text-sm mb-1">Amount (৳)</label>
            <input type="number" step="0.01" name="amount" value="{{ old('amount', $invoice->due) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block text-sm mb-1">Method</label>
            <select name="method" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                @foreach (['cash', 'bkash', 'nagad', 'rocket', 'card', 'bank'] as $m)
                    <option value="{{ $m }}" @selected(old('method') === $m)>{{ ucfirst($m) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm mb-1">Transaction ID (bKash/Nagad hole)</label>
            <input name="trx_id" value="{{ old('trx_id') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <button class="px-4 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">Receive payment</button>
    </form>
    @endif
</div>
<div class="mt-4"><a href="{{ route('invoices.index', ['month' => $invoice->billing_month]) }}" class="text-indigo-600 text-sm">&larr; Back to billing</a></div>
@endsection

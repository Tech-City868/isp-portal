@extends('layouts.customer')
@section('title', 'Invoice ' . $invoice->invoice_no)
@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-5 space-y-2 text-sm">
    <div class="text-lg font-semibold">{{ $invoice->invoice_no }}</div>
    <div><span class="text-slate-500">Name:</span> {{ $customer->name }} ({{ $customer->pppoe_username }})</div>
    <div><span class="text-slate-500">Package:</span> {{ $customer->package->name ?? '-' }}</div>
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
            <div class="text-slate-500 mb-1">Payments</div>
            @foreach ($invoice->payments as $p)
                <div class="flex justify-between"><span>{{ $p->paid_at?->format('d M Y') }} · {{ ucfirst($p->method) }} {{ $p->trx_id }}</span><span>৳ {{ number_format($p->amount) }}</span></div>
            @endforeach
        </div>
    @endif
</div>
@if ($invoice->due > 0)
<form method="POST" action="{{ route('my.bkash.pay', $invoice->id) }}" class="mt-4">
    @csrf
    <button class="px-5 py-2.5 rounded-lg bg-pink-600 text-white font-medium hover:bg-pink-700">Pay ৳ {{ number_format($invoice->due) }} with bKash</button>
</form>
@endif
<div class="mt-4 flex gap-3 text-sm">
    <a href="{{ route('my.dashboard') }}" class="text-indigo-600">&larr; Back</a>
    <button onclick="window.print()" class="text-indigo-600">Print</button>
</div>
@endsection

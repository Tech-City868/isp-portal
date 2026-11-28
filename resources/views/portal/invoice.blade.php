@extends('layouts.customer')
@section('title', 'Invoice ' . $invoice->invoice_no)
@section('content')
<div class="card">
    <div class="card-body">
        <h3 class="card-title">{{ $invoice->invoice_no }}</h3>
        <div class="datagrid">
            <div class="datagrid-item"><div class="datagrid-title">Name</div><div class="datagrid-content">{{ $customer->name }} ({{ $customer->pppoe_username }})</div></div>
            <div class="datagrid-item"><div class="datagrid-title">Package</div><div class="datagrid-content">{{ $customer->package->name ?? '-' }}</div></div>
            <div class="datagrid-item"><div class="datagrid-title">Month</div><div class="datagrid-content">{{ $invoice->billing_month }}</div></div>
            <div class="datagrid-item"><div class="datagrid-title">Due date</div><div class="datagrid-content">{{ $invoice->due_date->format('d M Y') }}</div></div>
            <div class="datagrid-item"><div class="datagrid-title">Amount</div><div class="datagrid-content fw-bold">৳ {{ number_format($invoice->amount) }}</div></div>
            <div class="datagrid-item"><div class="datagrid-title">Paid</div><div class="datagrid-content text-green fw-bold">৳ {{ number_format($invoice->paid_amount) }}</div></div>
            <div class="datagrid-item"><div class="datagrid-title">Due</div><div class="datagrid-content text-red fw-bold">৳ {{ number_format($invoice->due) }}</div></div>
            <div class="datagrid-item"><div class="datagrid-title">Status</div><div class="datagrid-content">
                @php $b = ['paid' => 'bg-green-lt', 'partial' => 'bg-yellow-lt', 'unpaid' => 'bg-red-lt'][$invoice->status]; @endphp
                <span class="badge {{ $b }}">{{ ucfirst($invoice->status) }}</span></div></div>
        </div>
    </div>
    @if ($invoice->payments->count())
        <div class="card-header border-top"><h3 class="card-title">Payments</h3></div>
        <div class="list-group list-group-flush">
            @foreach ($invoice->payments as $p)
                <div class="list-group-item d-flex justify-content-between">
                    <span>{{ $p->paid_at?->format('d M Y') }} · {{ ucfirst($p->method) }} {{ $p->trx_id }}</span>
                    <span>৳ {{ number_format($p->amount) }}</span>
                </div>
            @endforeach
        </div>
    @endif
    <div class="card-footer d-flex gap-2 align-items-center">
        <a href="{{ route('my.dashboard') }}" class="btn btn-outline-secondary">&larr; Back</a>
        <button type="button" onclick="window.print()" class="btn btn-outline-secondary">Print</button>
        @if ($invoice->due > 0)
            <div class="ms-auto d-flex gap-2">
                @if (\App\Services\Gateways::available('bkash', 'customer'))
                    <form method="POST" action="{{ route('my.bkash.pay', $invoice->id) }}">@csrf<button class="btn btn-pink">Pay ৳ {{ number_format($invoice->due) }} with bKash</button></form>
                @endif
                @if (\App\Services\Gateways::available('nagad', 'customer'))
                    <form method="POST" action="{{ route('my.nagad.pay', $invoice->id) }}">@csrf<button class="btn btn-orange">Pay ৳ {{ number_format($invoice->due) }} with Nagad</button></form>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection

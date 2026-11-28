@extends('layouts.customer')
@section('title', 'bKash (test)')
@section('content')
<div class="max-w-sm mx-auto bg-white rounded-xl border border-pink-200 p-6 space-y-4 text-center">
    <div class="text-xs text-amber-700 bg-amber-50 rounded-lg px-3 py-2">TEST MODE: eta nokol bKash page, asol taka katbe na.</div>
    <div class="text-pink-600 font-semibold text-lg">bKash Payment</div>
    <div class="text-sm text-slate-500">{{ $op->merchant_invoice }}</div>
    <div class="text-3xl font-semibold">৳ {{ number_format($op->amount) }}</div>
    <div class="flex gap-3 justify-center">
        <a href="{{ route('my.bkash.callback', ['paymentID' => $op->payment_id, 'status' => 'success']) }}" class="px-4 py-2 rounded-lg bg-pink-600 text-white">Pay (Success)</a>
        <a href="{{ route('my.bkash.callback', ['paymentID' => $op->payment_id, 'status' => 'failure']) }}" class="px-4 py-2 rounded-lg border border-slate-300">Fail</a>
        <a href="{{ route('my.bkash.callback', ['paymentID' => $op->payment_id, 'status' => 'cancel']) }}" class="px-4 py-2 rounded-lg border border-slate-300">Cancel</a>
    </div>
</div>
@endsection

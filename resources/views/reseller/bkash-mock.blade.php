@extends('layouts.reseller')
@section('title', 'bKash (test)')
@section('content')
<div class="row justify-content-center"><div class="col-md-6">
    <div class="card"><div class="card-body text-center">
        <div class="alert alert-warning">TEST MODE: eta nokol bKash page, asol taka katbe na.</div>
        <div class="h2 text-pink">bKash Payment</div>
        <div class="text-secondary mb-2">{{ $op->merchant_invoice }}</div>
        <div class="display-5 mb-4">৳ {{ number_format($op->amount) }}</div>
        <div class="d-flex gap-2 justify-content-center">
            <a href="{{ route('reseller.bkash.callback', ['paymentID' => $op->payment_id, 'status' => 'success']) }}" class="btn btn-pink">Pay (Success)</a>
            <a href="{{ route('reseller.bkash.callback', ['paymentID' => $op->payment_id, 'status' => 'failure']) }}" class="btn btn-outline-secondary">Fail</a>
            <a href="{{ route('reseller.bkash.callback', ['paymentID' => $op->payment_id, 'status' => 'cancel']) }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </div></div>
</div></div>
@endsection

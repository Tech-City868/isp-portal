@extends('layouts.reseller')
@section('title', 'Balance history')
@section('actions')
    <a href="{{ route('reseller.ledger.export') }}" class="btn btn-outline-primary">Download Billing CSV</a>
@endsection
@section('content')
<div class="card">
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Date</th><th>Type</th><th>Method</th><th>Reference</th><th>Note</th><th class="text-end">Amount</th><th class="text-end">Balance</th></tr></thead>
            <tbody>
            @forelse ($txns as $t)
                <tr>
                    <td>{{ $t->created_at->format('d M Y, h:i A') }}</td>
                    <td><span class="badge {{ $t->type === 'credit' ? 'bg-green-lt' : 'bg-red-lt' }}">{{ $t->type === 'credit' ? 'Credit' : 'Debit' }}</span></td>
                    <td>{{ $t->method === 'daily' ? 'Daily charge' : ucfirst($t->method) }}</td>
                    <td>{{ $t->reference ?: '-' }}</td>
                    <td class="wrap">{{ $t->note ?: '-' }}</td>
                    <td class="text-end {{ $t->type === 'credit' ? 'text-green' : 'text-red' }}">{{ $t->type === 'credit' ? '+' : '-' }}৳ {{ number_format($t->amount, 2) }}</td>
                    <td class="text-end fw-bold {{ $t->balance_after < 0 ? 'text-red' : '' }}">৳ {{ number_format($t->balance_after, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-secondary py-4">Ekhono kono lenden nai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $txns->links() }}</div>
</div>
@endsection

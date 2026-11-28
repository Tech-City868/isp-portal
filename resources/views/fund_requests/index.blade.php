@extends('layouts.admin')
@section('pretitle', 'MAC reseller')
@section('title', 'Fund requests')
@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="d-flex gap-2">
            <select name="status" class="form-select" style="max-width:200px" onchange="this.form.submit()">
                @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $k => $v)
                    <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </form>
        @if ($errors->has('fund'))
            <div class="alert alert-danger mt-3 mb-0" role="alert">{{ $errors->first('fund') }}</div>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Date</th><th>Reseller</th><th>Method</th><th>TrxID</th><th>Sender</th><th>Note</th><th class="text-end">Amount</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td>{{ $r->created_at->format('d M Y, h:i A') }}</td>
                    <td class="fw-bold"><a href="{{ route('resellers.show', $r->reseller_id) }}" class="text-reset">{{ $r->reseller->name ?? '-' }}</a></td>
                    <td>{{ ucfirst($r->method) }}</td>
                    <td><code>{{ $r->trx_id }}</code></td>
                    <td>{{ $r->sender_number ?: '-' }}</td>
                    <td class="wrap">{{ $r->note ?: '-' }}</td>
                    <td class="text-end fw-bold">৳ {{ number_format($r->amount, 2) }}</td>
                    <td>
                        @php $b = ['pending' => 'bg-yellow-lt', 'approved' => 'bg-green-lt', 'rejected' => 'bg-red-lt'][$r->status] ?? 'bg-secondary-lt'; @endphp
                        <span class="badge {{ $b }}">{{ ucfirst($r->status) }}</span>
                        @if ($r->status !== 'pending')<div class="text-secondary small">{{ $r->reviewed_by }}{{ $r->admin_note ? ': ' . $r->admin_note : '' }}</div>@endif
                    </td>
                    <td class="text-end">
                        @if ($r->status === 'pending')
                            <form method="POST" action="{{ route('fund-requests.approve', $r) }}" class="d-inline" onsubmit="return confirm('৳ {{ number_format($r->amount) }} {{ $r->reseller->name ?? '' }} er balance e jug korbe? TrxID ta ki tumi check korecho?')">
                                @csrf<button class="btn btn-sm btn-success">Approve</button>
                            </form>
                            <form method="POST" action="{{ route('fund-requests.reject', $r) }}" class="d-inline-flex gap-1">
                                @csrf
                                <input name="admin_note" class="form-control form-control-sm" style="width:130px" placeholder="Karon (optional)">
                                <button class="btn btn-sm btn-outline-danger">Reject</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-secondary py-4">Kono request nai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $rows->links() }}</div>
</div>
@endsection

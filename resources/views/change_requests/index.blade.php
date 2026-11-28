@extends('layouts.admin')
@section('pretitle', 'Client')
@section('title', 'Change request')
@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="d-flex gap-2">
            <select name="status" class="form-select" style="max-width:220px" onchange="this.form.submit()">
                @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $k => $v)
                    <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Date</th><th>Client</th><th>Current package</th><th>Requested package</th><th>Note</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td>{{ $r->created_at->format('d M Y, h:i A') }}</td>
                    <td class="fw-bold">{{ $r->customer->name ?? '-' }} <span class="text-secondary fw-normal">({{ $r->customer->pppoe_username ?? '-' }})</span></td>
                    <td>{{ $r->customer->package->name ?? '-' }}</td>
                    <td class="fw-bold">{{ $r->newPackage->name ?? '-' }}</td>
                    <td class="wrap">{{ $r->note ?: '-' }}</td>
                    <td>@php $b = ['pending' => 'bg-yellow-lt', 'approved' => 'bg-green-lt', 'rejected' => 'bg-red-lt'][$r->status] ?? 'bg-secondary-lt'; @endphp
                        <span class="badge {{ $b }}">{{ ucfirst($r->status) }}</span>
                        @if ($r->status !== 'pending')<div class="text-secondary small">{{ $r->reviewed_by }}{{ $r->admin_note ? ': ' . $r->admin_note : '' }}</div>@endif</td>
                    <td class="text-end">
                        @if ($r->status === 'pending')
                            <form method="POST" action="{{ route('change-requests.approve', $r) }}" class="d-inline-flex gap-1" onsubmit="return confirm('Approve korbe?')">
                                @csrf
                                <input type="date" name="run_on" class="form-control form-control-sm" style="width:150px" title="Faka = ekhon-i">
                                <button class="btn btn-sm btn-success">Approve</button>
                            </form>
                            <form method="POST" action="{{ route('change-requests.reject', $r) }}" class="d-inline-flex gap-1">
                                @csrf
                                <input name="admin_note" class="form-control form-control-sm" style="width:120px" placeholder="Karon">
                                <button class="btn btn-sm btn-outline-danger">Reject</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-secondary py-4">Kono change request nai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center">
        <span class="text-secondary small">Approve er shomoy date faka rakhle package ekhon-i change hobe, date dile oi din raat 12:15 e (Scheduler e).</span>
        {{ $rows->links() }}
    </div>
</div>
@endsection

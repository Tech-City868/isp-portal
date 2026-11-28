@extends('layouts.admin')
@section('pretitle', 'Leave management')
@section('title', 'Leave application')
@section('content')
<div class="row row-cards">
    <div class="col-lg-4">
        <form method="POST" action="{{ route('leave.store') }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">New application</h3></div>
            <div class="card-body">
                @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
                <div class="mb-2"><label class="form-label">Employee</label>
                    <select name="employee_id" class="form-select" required><option value="">Select</option>
                        @foreach ($employees as $e)<option value="{{ $e->id }}" @selected(old('employee_id') == $e->id)>{{ $e->name }} ({{ $e->emp_code }})</option>@endforeach</select></div>
                <div class="mb-2"><label class="form-label">Leave type</label>
                    <select name="leave_type_id" class="form-select" required><option value="">Select</option>
                        @foreach ($types as $t)<option value="{{ $t->id }}" @selected(old('leave_type_id') == $t->id)>{{ $t->name }} ({{ (float) $t->days_per_year }} din/{{ $t->is_paid ? 'paid' : 'unpaid' }})</option>@endforeach</select>
                    @if ($types->isEmpty())<div class="form-hint text-danger">Age Leave management → Leave type add koro.</div>@endif</div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label">From</label><input type="date" name="from_date" value="{{ old('from_date', today()->toDateString()) }}" class="form-control" required></div>
                    <div class="col-6"><label class="form-label">To</label><input type="date" name="to_date" value="{{ old('to_date', today()->toDateString()) }}" class="form-control" required></div>
                </div>
                <div class="mb-2"><label class="form-label">Reason</label><input name="reason" value="{{ old('reason') }}" class="form-control" maxlength="500"></div>
                <label class="form-check"><input type="checkbox" name="override" value="1" class="form-check-input"><span class="form-check-label">Balance sheshe holeo allow (override)</span></label>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Submit</button></div>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body border-bottom py-3">
                <form method="GET" class="row g-2">
                    <div class="col-md-4"><select name="status" class="form-select"><option value="">All status</option>
                        @foreach (['pending', 'approved', 'rejected'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
                    <div class="col-md-5"><select name="employee" class="form-select"><option value="">All employee</option>
                        @foreach ($employees as $e)<option value="{{ $e->id }}" @selected((string) $emp === (string) $e->id)>{{ $e->name }}</option>@endforeach</select></div>
                    <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter table-compact">
                    <thead><tr><th>Employee</th><th>Type</th><th>From - To</th><th class="text-end">Days</th><th>Reason</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    @forelse ($rows as $r)
                        @php $b = ['pending' => 'bg-yellow-lt', 'approved' => 'bg-green-lt', 'rejected' => 'bg-red-lt'][$r->status] ?? ''; @endphp
                        <tr>
                            <td class="fw-bold">{{ $r->name }} <span class="text-secondary fw-normal">({{ $r->emp_code }})</span></td>
                            <td>{{ $r->type }} @unless ($r->is_paid)<span class="badge bg-orange-lt">unpaid</span>@endunless</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($r->from_date)->format('d M') }} - {{ \Illuminate\Support\Carbon::parse($r->to_date)->format('d M Y') }}</td>
                            <td class="text-end">{{ $r->days }}</td><td class="wrap">{{ $r->reason ?: '-' }}</td>
                            <td><span class="badge {{ $b }}">{{ ucfirst($r->status) }}</span>@if ($r->admin_note)<div class="text-secondary small">{{ $r->admin_note }}</div>@endif</td>
                            <td class="text-end text-nowrap">
                                @if ($r->status === 'pending')
                                    <form method="POST" action="{{ route('leave.approve', $r->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-success">Approve</button></form>
                                    <form method="POST" action="{{ route('leave.reject', $r->id) }}" class="d-inline-flex gap-1">@csrf<input name="admin_note" class="form-control form-control-sm" style="width:100px" placeholder="Karon"><button class="btn btn-sm btn-outline-danger">Reject</button></form>
                                @endif
                                @if ($r->status !== 'approved')
                                    <form method="POST" action="{{ route('leave.destroy', $r->id) }}" class="d-inline" onsubmit="return confirm('Delete korbe?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-secondary">×</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-4">Kono application nai.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">{{ $rows->links() }}</div>
        </div>
    </div>
</div>
@endsection

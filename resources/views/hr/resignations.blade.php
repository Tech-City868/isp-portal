@extends('layouts.admin')
@section('pretitle', 'HR & Payroll')
@section('title', 'Resignation')
@section('content')
<div class="row row-cards">
    <div class="col-lg-4">
        <form method="POST" action="{{ route('hr.resignations.store') }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">New resignation</h3></div>
            <div class="card-body">
                @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
                <div class="mb-3"><label class="form-label">Employee</label>
                    <select name="employee_id" class="form-select" required><option value="">Select</option>
                        @foreach ($employees as $e)<option value="{{ $e->id }}" @selected(old('employee_id') == $e->id)>{{ $e->name }} ({{ $e->emp_code }})</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Resign rule</label>
                    <select name="rule_id" class="form-select"><option value="">-</option>
                        @foreach ($rules as $r)<option value="{{ $r->id }}" @selected(old('rule_id') == $r->id)>{{ $r->name }} ({{ $r->notice_days }} din notice)</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Resign date</label><input type="date" name="resign_date" value="{{ old('resign_date', today()->toDateString()) }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Last working date</label><input type="date" name="last_working_date" value="{{ old('last_working_date') }}" class="form-control">
                    <div class="form-hint">Faka = resign date + rule er notice din</div></div>
                <div class="mb-3"><label class="form-label">Reason</label><input name="reason" value="{{ old('reason') }}" class="form-control" maxlength="500"></div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Submit</button></div>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Resignations</h3></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter table-compact">
                    <thead><tr><th>Employee</th><th>Rule</th><th>Resign date</th><th>Last working</th><th>Reason</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <td class="fw-bold">{{ $r->name }} <span class="text-secondary fw-normal">({{ $r->emp_code }})</span></td>
                            <td>{{ $r->rule ?: '-' }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($r->resign_date)->format('d M Y') }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($r->last_working_date)->format('d M Y') }}</td>
                            <td class="wrap">{{ $r->reason ?: '-' }}</td>
                            <td>@php $b = ['pending' => 'bg-yellow-lt', 'approved' => 'bg-green-lt', 'rejected' => 'bg-red-lt'][$r->status] ?? ''; @endphp<span class="badge {{ $b }}">{{ ucfirst($r->status) }}</span></td>
                            <td class="text-end text-nowrap">
                                @if ($r->status === 'pending')
                                    <form method="POST" action="{{ route('hr.resignations.approve', $r->id) }}" class="d-inline" onsubmit="return confirm('Approve korle employee Resigned hoye jabe.')">@csrf<button class="btn btn-sm btn-success">Approve</button></form>
                                    <form method="POST" action="{{ route('hr.resignations.reject', $r->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-danger">Reject</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-4">Kono resignation nai.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@extends('layouts.admin')
@section('pretitle', 'HR & Payroll')
@section('title', 'Rejoin')
@section('content')
<div class="row row-cards">
    <div class="col-lg-4">
        <form method="POST" action="{{ route('hr.rejoin.store') }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">Employee rejoin</h3></div>
            <div class="card-body">
                @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
                <div class="mb-3"><label class="form-label">Resigned employee</label>
                    <select name="employee_id" class="form-select" required><option value="">Select</option>
                        @foreach ($employees as $e)<option value="{{ $e->id }}" @selected(old('employee_id') == $e->id)>{{ $e->name }} ({{ $e->emp_code }}) · resigned {{ $e->resigned_on ? \Illuminate\Support\Carbon::parse($e->resigned_on)->format('d M Y') : '' }}</option>@endforeach</select>
                    @if ($employees->isEmpty())<div class="form-hint">Kono resigned employee nai.</div>@endif</div>
                <div class="mb-3"><label class="form-label">Rejoin date</label><input type="date" name="rejoin_date" value="{{ old('rejoin_date', today()->toDateString()) }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Notun basic salary (optional)</label><input type="number" step="0.01" name="basic_salary" value="{{ old('basic_salary') }}" class="form-control"></div>
                <div class="mb-3"><label class="form-label">Note</label><input name="note" value="{{ old('note') }}" class="form-control" maxlength="255"></div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Rejoin</button></div>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Rejoin history</h3></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter table-compact">
                    <thead><tr><th>Employee</th><th>Rejoin date</th><th class="text-end">New basic</th><th>Note</th><th>By</th></tr></thead>
                    <tbody>
                    @forelse ($rows as $r)
                        <tr><td class="fw-bold">{{ $r->name }} <span class="text-secondary fw-normal">({{ $r->emp_code }})</span></td>
                            <td>{{ \Illuminate\Support\Carbon::parse($r->rejoin_date)->format('d M Y') }}</td>
                            <td class="text-end">{{ $r->basic_salary !== null ? number_format($r->basic_salary, 2) : '-' }}</td><td class="wrap">{{ $r->note ?: '-' }}</td><td>{{ $r->created_by }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-4">Kono rejoin nai.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

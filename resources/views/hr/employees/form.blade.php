@extends('layouts.admin')
@section('pretitle', 'HR & Payroll')
@section('title', $emp->id ? 'Edit employee' : 'Add employee')
@section('content')
@php $v = fn ($k) => old($k, $emp->{$k} ?? ''); @endphp
<form method="POST" action="{{ $emp->id ? route('hr.employees.update', $emp->id) : route('hr.employees.store') }}" class="card">
    @csrf
    @if ($emp->id) @method('PUT') @endif
    <div class="card-body">
        @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
        <div class="row g-3">
            <div class="col-md-3"><label class="form-label">Employee code</label><input name="emp_code" value="{{ $v('emp_code') }}" class="form-control" placeholder="Faka = auto"></div>
            <div class="col-md-5"><label class="form-label">Name</label><input name="name" value="{{ $v('name') }}" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label">Phone</label><input name="phone" value="{{ $v('phone') }}" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label">Email</label><input type="email" name="email" value="{{ $v('email') }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">NID</label><input name="nid" value="{{ $v('nid') }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Joining date</label><input type="date" name="joining_date" value="{{ $v('joining_date') }}" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label">Department</label>
                <select name="department_id" class="form-select"><option value="">-</option>
                    @foreach ($departments as $d)<option value="{{ $d->id }}" @selected((string) $v('department_id') === (string) $d->id)>{{ $d->name }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">Position</label>
                <select name="position_id" class="form-select"><option value="">-</option>
                    @foreach ($positions as $p)<option value="{{ $p->id }}" @selected((string) $v('position_id') === (string) $p->id)>{{ $p->name }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">Basic salary (৳)</label><input type="number" step="0.01" name="basic_salary" value="{{ $v('basic_salary') }}" class="form-control" required></div>
            <div class="col-md-8"><label class="form-label">Address</label><input name="address" value="{{ $v('address') }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Bank / bKash info</label><input name="bank_info" value="{{ $v('bank_info') }}" class="form-control"></div>
            <div class="col-12"><label class="form-label">Note</label><input name="note" value="{{ $v('note') }}" class="form-control"></div>
        </div>
    </div>
    <div class="card-header border-top"><h3 class="card-title">Payheads (allowance / deduction)</h3></div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr><th>Payhead</th><th>Type</th><th>Default</th><th style="width:180px">Ei employee er value (faka = default)</th></tr></thead>
            <tbody>
            @forelse ($payheads as $ph)
                @php $on = old("ph.{$ph->id}.on", $assigned->has($ph->id)); @endphp
                <tr>
                    <td><label class="form-check m-0"><input type="checkbox" name="ph[{{ $ph->id }}][on]" value="1" class="form-check-input" @checked($on)><span class="form-check-label">{{ $ph->name }}</span></label></td>
                    <td><span class="badge {{ $ph->type === 'earning' ? 'bg-green-lt' : 'bg-red-lt' }}">{{ ucfirst($ph->type) }}</span></td>
                    <td>{{ $ph->calc === 'percent' ? $ph->value . '% of basic' : '৳ ' . number_format($ph->value, 2) }}</td>
                    <td><input type="number" step="0.01" name="ph[{{ $ph->id }}][value]" value="{{ old("ph.{$ph->id}.value", $assigned[$ph->id] ?? '') }}" class="form-control form-control-sm"></td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-secondary">Kono payhead nai. HR & Payroll → Payhead e add koro (jemon House rent, Provident fund).</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer text-end">
        <a href="{{ route('hr.employees.index') }}" class="btn btn-link">Cancel</a>
        <button class="btn btn-primary">Save</button>
    </div>
</form>
@endsection

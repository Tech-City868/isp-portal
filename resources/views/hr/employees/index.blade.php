@extends('layouts.admin')
@section('pretitle', 'HR & Payroll')
@section('title', 'Employee list')
@section('actions')
    <a href="{{ route('hr.employees.create') }}" class="btn btn-primary"><x-icon name="plus" /> Add employee</a>
@endsection
@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="row g-2">
            <div class="col-md-4"><input name="q" value="{{ $q }}" class="form-control" placeholder="Name, phone, code"></div>
            <div class="col-md-2"><select name="status" class="form-select"><option value="">All status</option>
                <option value="active" @selected($status === 'active')>Active</option><option value="resigned" @selected($status === 'resigned')>Resigned</option></select></div>
            <div class="col-md-3"><select name="department" class="form-select"><option value="">All department</option>
                @foreach ($departments as $d)<option value="{{ $d->id }}" @selected((string) $dept === (string) $d->id)>{{ $d->name }}</option>@endforeach</select></div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr><th>Code</th><th>Name</th><th>Phone</th><th>Department</th><th>Position</th><th>Joining</th><th class="text-end">Basic</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            @forelse ($employees as $e)
                <tr>
                    <td class="text-secondary">{{ $e->emp_code }}</td><td class="fw-bold">{{ $e->name }}</td><td>{{ $e->phone }}</td>
                    <td>{{ $e->dept ?: '-' }}</td><td>{{ $e->pos ?: '-' }}</td>
                    <td>{{ \Illuminate\Support\Carbon::parse($e->joining_date)->format('d M Y') }}</td>
                    <td class="text-end">{{ number_format($e->basic_salary, 2) }}</td>
                    <td><span class="badge {{ $e->status === 'active' ? 'bg-green-lt' : 'bg-red-lt' }}">{{ ucfirst($e->status) }}</span></td>
                    <td class="text-end"><a href="{{ route('hr.employees.edit', $e->id) }}" class="btn btn-sm btn-outline-primary">Edit</a></td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-secondary py-4">Kono employee nai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $employees->links() }}</div>
</div>
@endsection

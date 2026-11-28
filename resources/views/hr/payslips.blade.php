@extends('layouts.admin')
@section('pretitle', 'HR & Payroll')
@section('title', 'Payslip')
@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="row g-2">
            <div class="col-md-3"><input type="month" name="month" value="{{ $month }}" class="form-control"></div>
            <div class="col-md-4"><input name="q" value="{{ $q }}" class="form-control" placeholder="Employee name / code"></div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr><th>Month</th><th>Code</th><th>Employee</th><th class="text-end">Net salary</th><th>Status</th><th class="text-end">Payslip</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $r->month)->format('M Y') }}</td><td class="text-secondary">{{ $r->emp_code }}</td><td class="fw-bold">{{ $r->name }}</td>
                    <td class="text-end">{{ number_format($r->net, 2) }}</td>
                    <td><span class="badge {{ $r->status === 'paid' ? 'bg-green-lt' : 'bg-yellow-lt' }}">{{ ucfirst($r->status) }}</span></td>
                    <td class="text-end"><a href="{{ route('hr.payslips.show', $r->id) }}" target="_blank" class="btn btn-sm btn-outline-primary">View / Print</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4">Kono payslip nai. Age Payroll generate koro.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $rows->links() }}</div>
</div>
@endsection

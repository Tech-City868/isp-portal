@extends('layouts.admin')
@section('pretitle', 'HR & Payroll')
@section('title', 'Payroll')
@section('content')
@php $methods = \App\Services\Accounting::METHODS; @endphp
<div class="row g-2 mb-3">
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Employees" :value="number_format($tiles['count'])" color="cyan" icon="users" caption="Payroll toiri hoyeche" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Total net salary" :value="'৳ ' . number_format($tiles['net'])" color="teal" icon="wallet" caption="Ei mash" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Paid" :value="'৳ ' . number_format($tiles['paid'])" color="purple" icon="check-circle" caption="Salary dewa hoyeche" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Unpaid" :value="'৳ ' . number_format($tiles['unpaid'])" color="slate" icon="alert" caption="Baki" /></div>
</div>
<div class="card mb-3"><div class="card-body">
    <div class="row g-3 align-items-end">
        <form method="GET" class="col-auto d-flex gap-2 align-items-end">
            <div><label class="form-label">Month</label><input type="month" name="month" value="{{ $month }}" class="form-control"></div>
            <button class="btn btn-outline-secondary">Show</button>
        </form>
        <form method="POST" action="{{ route('hr.payroll.generate') }}" class="col-auto d-flex gap-3 align-items-end">
            @csrf<input type="hidden" name="month" value="{{ $month }}">
            <label class="form-check mb-2"><input type="checkbox" name="regen" value="1" class="form-check-input"><span class="form-check-label">Unpaid gulo abar hisab koro</span></label>
            <button class="btn btn-primary">Generate payroll</button>
        </form>
        <form method="POST" action="{{ route('hr.payroll.pay-all') }}" class="col-auto d-flex gap-2 align-items-end" onsubmit="return confirm('Shob unpaid salary pay korbe?')">
            @csrf<input type="hidden" name="month" value="{{ $month }}">
            <select name="method" class="form-select">@foreach ($methods as $m)<option value="{{ $m }}">{{ ucfirst($m) }}</option>@endforeach</select>
            <button class="btn btn-success text-nowrap">Pay all unpaid</button>
        </form>
    </div>
    <div class="text-secondary small mt-2">Salary = basic + allowance − deduction − (absent din × basic ÷ mash er din). Pay korle Expense (Salary) entry toiri hoy.</div>
</div></div>
<div class="card">
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr><th>Code</th><th>Employee</th><th>Department</th><th class="text-end">Basic</th><th class="text-end">Allowance</th><th class="text-end">Deduction</th><th class="text-end">Absent</th><th class="text-end">Net</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td class="text-secondary">{{ $r->emp_code }}</td><td class="fw-bold">{{ $r->name }}</td><td>{{ $r->dept ?: '-' }}</td>
                    <td class="text-end">{{ number_format($r->basic, 2) }}</td><td class="text-end text-green">{{ number_format($r->earnings, 2) }}</td>
                    <td class="text-end text-red">{{ number_format($r->deductions, 2) }}</td>
                    <td class="text-end">{{ $r->absent_days }} din<br><span class="text-red small">{{ number_format($r->absent_deduction, 2) }}</span></td>
                    <td class="text-end fw-bold">{{ number_format($r->net, 2) }}</td>
                    <td><span class="badge {{ $r->status === 'paid' ? 'bg-green-lt' : 'bg-yellow-lt' }}">{{ ucfirst($r->status) }}</span>@if ($r->paid_at)<div class="text-secondary small">{{ ucfirst($r->method) }} · {{ \Illuminate\Support\Carbon::parse($r->paid_at)->format('d M') }}</div>@endif</td>
                    <td class="text-end text-nowrap">
                        @if ($r->status === 'unpaid')
                            <form method="POST" action="{{ route('hr.payroll.pay', $r->id) }}" class="d-inline-flex gap-1">
                                @csrf<select name="method" class="form-select form-select-sm" style="width:90px">@foreach ($methods as $m)<option value="{{ $m }}">{{ ucfirst($m) }}</option>@endforeach</select>
                                <button class="btn btn-sm btn-success">Pay</button>
                            </form>
                            <form method="POST" action="{{ route('hr.payroll.destroy', $r->id) }}" class="d-inline" onsubmit="return confirm('Payroll delete korbe?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
                        @endif
                        <a href="{{ route('hr.payslips.show', $r->id) }}" target="_blank" class="btn btn-sm btn-outline-primary">Payslip</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" class="text-center text-secondary py-4">Ei mashe payroll nai. "Generate payroll" chapo.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

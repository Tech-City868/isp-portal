@extends('layouts.admin')
@section('pretitle', 'HR & Payroll')
@section('title', 'Attendance')
@section('content')
<div class="card mb-3"><div class="card-body">
    <form method="GET" class="d-flex gap-2 align-items-end">
        <div><label class="form-label">Date</label><input type="date" name="date" value="{{ $date }}" max="{{ today()->toDateString() }}" class="form-control"></div>
        <button class="btn btn-outline-secondary">Show</button>
    </form>
</div></div>
<form method="POST" action="{{ route('hr.attendance.store') }}" class="card mb-3">
    @csrf
    <input type="hidden" name="date" value="{{ $date }}">
    <div class="card-header"><h3 class="card-title">{{ \Illuminate\Support\Carbon::parse($date)->format('d M Y') }}</h3></div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr><th>Code</th><th>Employee</th><th>Department</th><th style="width:150px">Status</th><th style="width:130px">In</th><th style="width:130px">Out</th><th>Note</th></tr></thead>
            <tbody>
            @forelse ($emps as $e)
                @php $a = $att[$e->id] ?? null; @endphp
                <tr>
                    <td class="text-secondary">{{ $e->emp_code }}</td><td class="fw-bold">{{ $e->name }}</td><td>{{ $e->dept ?: '-' }}</td>
                    <td><select name="rows[{{ $e->id }}][status]" class="form-select form-select-sm">
                        @foreach (['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late', 'leave' => 'Leave'] as $k => $lb)<option value="{{ $k }}" @selected(($a->status ?? 'present') === $k)>{{ $lb }}</option>@endforeach
                    </select></td>
                    <td><input type="time" name="rows[{{ $e->id }}][in_time]" value="{{ $a && $a->in_time ? substr($a->in_time, 0, 5) : '' }}" class="form-control form-control-sm"></td>
                    <td><input type="time" name="rows[{{ $e->id }}][out_time]" value="{{ $a && $a->out_time ? substr($a->out_time, 0, 5) : '' }}" class="form-control form-control-sm"></td>
                    <td><input name="rows[{{ $e->id }}][note]" value="{{ $a->note ?? '' }}" class="form-control form-control-sm" maxlength="200"></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-secondary py-4">Ei date e kono active employee nai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($emps->count())<div class="card-footer text-end"><button class="btn btn-primary">Save attendance</button></div>@endif
</form>
<div class="card">
    <div class="card-header"><h3 class="card-title">{{ \Illuminate\Support\Carbon::parse($date)->format('F Y') }} summary</h3></div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr><th>Employee</th><th class="text-end">Present</th><th class="text-end">Absent</th><th class="text-end">Late</th><th class="text-end">Leave</th></tr></thead>
            <tbody>
            @foreach ($emps as $e)
                @php $s = $sum[$e->id] ?? null; @endphp
                <tr><td>{{ $e->name }}</td><td class="text-end">{{ $s->p ?? 0 }}</td><td class="text-end {{ ($s->a ?? 0) > 0 ? 'text-red fw-bold' : '' }}">{{ $s->a ?? 0 }}</td><td class="text-end">{{ $s->l ?? 0 }}</td><td class="text-end">{{ $s->v ?? 0 }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

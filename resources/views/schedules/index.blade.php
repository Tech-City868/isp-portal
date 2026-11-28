@extends('layouts.admin')
@section('pretitle', 'Client')
@section('title', 'Scheduler')
@section('content')
<div class="row row-cards">
    <div class="col-lg-4">
        <form method="POST" action="{{ route('schedules.store') }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">New schedule</h3></div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="mb-3"><label class="form-label">Client (PPPoE ID ba code)</label>
                    <input name="client" value="{{ old('client') }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Action</label>
                    <select name="action" id="sch-action" class="form-select">
                        @foreach (['package' => 'Package change', 'suspend' => 'Suspend', 'activate' => 'Activate', 'left' => 'Mark as left'] as $k => $v)
                            <option value="{{ $k }}" @selected(old('action', 'package') === $k)>{{ $v }}</option>
                        @endforeach
                    </select></div>
                <div class="mb-3" id="sch-pkg"><label class="form-label">New package</label>
                    <select name="package_id" class="form-select">
                        <option value="">Select</option>
                        @foreach ($packages as $p)<option value="{{ $p->id }}" @selected(old('package_id') == $p->id)>{{ $p->name }}</option>@endforeach
                    </select></div>
                <div class="mb-3"><label class="form-label">Date</label>
                    <input type="date" name="run_on" value="{{ old('run_on', now()->addDay()->toDateString()) }}" class="form-control" required>
                    <div class="form-hint">Ajker date dile ekhon-i apply hobe.</div></div>
                <div class="mb-3"><label class="form-label">Note</label><input name="note" value="{{ old('note') }}" class="form-control"></div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Schedule</button></div>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Scheduled changes</h3>
                <div class="card-actions">
                    <form method="GET"><select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach (['scheduled' => 'Scheduled', 'done' => 'Done', 'failed' => 'Failed', 'cancelled' => 'Cancelled', 'all' => 'All'] as $k => $v)
                            <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
                        @endforeach
                    </select></form>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Date</th><th>Client</th><th>Action</th><th>Source</th><th>Status</th><th class="text-end"></th></tr></thead>
                    <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <td>{{ $r->run_on->format('d M Y') }}</td>
                            <td class="fw-bold">{{ $r->customer->name ?? '-' }} <span class="text-secondary fw-normal">({{ $r->customer->pppoe_username ?? '-' }})</span></td>
                            <td>{{ ['package' => 'Package → ' . ($r->package->name ?? '?'), 'suspend' => 'Suspend', 'activate' => 'Activate', 'left' => 'Mark as left'][$r->action] ?? $r->action }}</td>
                            <td>{{ $r->source === 'request' ? 'Change request' : 'Admin' }}</td>
                            <td>@php $b = ['scheduled' => 'bg-yellow-lt', 'done' => 'bg-green-lt', 'failed' => 'bg-red-lt', 'cancelled' => 'bg-secondary-lt'][$r->status] ?? 'bg-secondary-lt'; @endphp
                                <span class="badge {{ $b }}">{{ ucfirst($r->status) }}</span>
                                @if ($r->result)<div class="text-secondary small">{{ $r->result }}</div>@endif</td>
                            <td class="text-end">
                                @if ($r->status === 'scheduled')
                                    <form method="POST" action="{{ route('schedules.cancel', $r) }}" onsubmit="return confirm('Cancel korbe?')">@csrf<button class="btn btn-sm btn-outline-danger">Cancel</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">Kono schedule nai.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">{{ $rows->links() }}</div>
        </div>
    </div>
</div>
<script>
(function () {
    var a = document.getElementById('sch-action'), p = document.getElementById('sch-pkg');
    function sync() { p.style.display = a.value === 'package' ? '' : 'none'; }
    a.addEventListener('change', sync); sync();
})();
</script>
@endsection

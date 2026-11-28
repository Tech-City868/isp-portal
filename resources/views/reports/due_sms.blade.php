@extends('layouts.admin')
@section('pretitle', 'Report')
@section('title', 'Due customer SMS')
@section('content')
@php
    $default = 'Dear {name}, your internet bill Tk {due} is due since {due_date}. Please pay to avoid disconnection. - {company}';
@endphp
<div class="card mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-6 col-md-2"><label class="form-label">Zone</label>
            <select name="zone" class="form-select">@foreach ($zones as $k => $v)<option value="{{ $k }}" @selected((string) request('zone') === (string) $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><label class="form-label">Package</label>
            <select name="package" class="form-select"><option value="">All package</option>
                @foreach ($packages as $p)<option value="{{ $p->id }}" @selected((string) request('package') === (string) $p->id)>{{ $p->name }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><label class="form-label">Minimum due (৳)</label><input type="number" name="min_due" value="{{ request('min_due', 1) }}" class="form-control"></div>
        <div class="col-6 col-md-2"><label class="form-label">Overdue</label>
            <select name="overdue" class="form-select"><option value="">Shob due</option><option value="1" @selected(request('overdue') === '1')>Shudhu due date pare gese</option></select></div>
        <div class="col-auto"><button class="btn btn-primary">Filter</button></div>
    </form>
</div></div>

<form method="POST" action="{{ route('reports.due-sms.send') }}" id="due-form">
    @csrf
    <input type="hidden" name="filters" value="{{ $qs }}">
    <div class="card mb-3"><div class="card-body">
        <label class="form-label">Message (placeholder: {name} {due} {invoice} {due_date} {id} {company})</label>
        <textarea name="message" rows="3" maxlength="300" class="form-control" required>{{ old('message', $default) }}</textarea>
        <div class="d-flex flex-wrap gap-3 align-items-center mt-3">
            <label class="form-check m-0"><input type="radio" name="scope" value="selected" class="form-check-input" checked><span class="form-check-label">Selected (<span id="due-sel">0</span>)</span></label>
            <label class="form-check m-0"><input type="radio" name="scope" value="filtered" class="form-check-input"><span class="form-check-label">Shob {{ $rows->count() }} ta (filter)</span></label>
            <label class="form-check m-0"><input type="checkbox" name="skip_today" value="1" class="form-check-input" checked><span class="form-check-label">Ajke age-i due SMS gele skip</span></label>
            <button class="btn btn-primary ms-auto"><x-icon name="send" /> Send SMS</button>
        </div>
        <div class="text-secondary small mt-2">Ekbare max 300 ta. SMS driver: <b>{{ config('sms.driver') }}</b> @if (config('sms.driver') !== 'http')(log mode: asol SMS jay na)@endif</div>
    </div></div>

    <div class="card">
        <div class="table-responsive">
            <table class="table card-table table-vcenter table-compact">
                <thead><tr><th style="width:28px"><input type="checkbox" id="due-all" class="form-check-input"></th><th>Client</th><th>PPPoE ID</th><th>Phone</th><th>Invoice</th><th>Oldest due date</th><th class="text-end">Due</th></tr></thead>
                <tbody>
                @forelse ($rows as $r)
                    <tr>
                        <td><input type="checkbox" name="ids[]" value="{{ $r->id }}" class="form-check-input due-row"></td>
                        <td class="fw-bold">{{ $r->name }}</td><td>{{ $r->pppoe_username }}</td><td>{{ $r->phone }}</td><td>{{ $r->invoice }}</td>
                        <td class="{{ \Illuminate\Support\Carbon::parse($r->oldest)->isPast() ? 'text-red' : '' }}">{{ \Illuminate\Support\Carbon::parse($r->oldest)->format('d M Y') }}</td>
                        <td class="text-end fw-bold">৳ {{ number_format($r->due, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-secondary py-4">Ei filter e kono due client nai.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</form>
<script>
(function () {
    var all = document.getElementById('due-all'), form = document.getElementById('due-form');
    function rows() { return document.querySelectorAll('.due-row'); }
    function count() { var n = 0; rows().forEach(function (c) { if (c.checked) n++; }); document.getElementById('due-sel').textContent = n; return n; }
    if (all) all.addEventListener('change', function () { rows().forEach(function (c) { c.checked = all.checked; }); count(); });
    rows().forEach(function (c) { c.addEventListener('change', count); });
    form.addEventListener('submit', function (e) {
        var scope = form.querySelector('[name=scope]:checked').value;
        if (scope === 'selected' && count() === 0) { e.preventDefault(); alert('Kono client select kora nai.'); return; }
        if (!confirm('SMS pathabe?')) e.preventDefault();
    });
    count();
})();
</script>
@endsection

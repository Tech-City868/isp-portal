@extends('layouts.admin')
@section('pretitle', 'Support & ticketing')
@section('title', $mode === 'history' ? 'Support history' : 'Client support')
@section('actions')
    <a href="{{ route('tickets.create') }}" class="btn btn-primary"><x-icon name="plus" /> Open ticket</a>
@endsection
@section('content')
@php
    $pri = ['urgent' => 'bg-red-lt', 'high' => 'bg-orange-lt', 'normal' => 'bg-blue-lt', 'low' => 'bg-secondary-lt'];
    $sta = ['open' => 'bg-yellow-lt', 'in_progress' => 'bg-azure-lt', 'resolved' => 'bg-green-lt', 'closed' => 'bg-secondary-lt'];
@endphp
<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="row g-2">
            <div class="col-md-3"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Ticket no, subject, client"></div>
            <div class="col-md-2"><select name="category" class="form-select"><option value="">All category</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected((string) request('category') === (string) $c->id)>{{ $c->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="priority" class="form-select"><option value="">All priority</option>
                @foreach (['urgent', 'high', 'normal', 'low'] as $p)<option value="{{ $p }}" @selected(request('priority') === $p)>{{ ucfirst($p) }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="zone" class="form-select"><option value="">All zone</option>
                @foreach ($zones as $z)<option value="{{ $z->id }}" @selected((string) request('zone') === (string) $z->id)>{{ $z->name }}</option>@endforeach</select></div>
            @if ($mode === 'open')
                <div class="col-md-2"><select name="status" class="form-select"><option value="">Open + in progress</option>
                    <option value="open" @selected(request('status') === 'open')>Open</option>
                    <option value="in_progress" @selected(request('status') === 'in_progress')>In progress</option></select></div>
                <div class="col-md-2"><select name="assigned" class="form-select"><option value="">All assigned</option>
                    @foreach ($staff as $s)<option value="{{ $s }}" @selected(request('assigned') === $s)>{{ $s }}</option>@endforeach</select></div>
            @else
                <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control" title="Resolved from"></div>
                <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control" title="Resolved to"></div>
                <div class="col-md-2"><select name="solver" class="form-select"><option value="">All solver</option>
                    @foreach ($staff as $s)<option value="{{ $s }}" @selected(request('solver') === $s)>{{ $s }}</option>@endforeach</select></div>
            @endif
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr>
                <th>Ticket</th><th>Client</th><th>Zone</th><th>Category</th><th>Subject</th><th>Priority</th><th>Status</th>
                <th>Assigned</th><th>{{ $mode === 'history' ? 'Resolved' : 'Created' }}</th>@if ($mode === 'history')<th>Solver</th>@endif<th></th>
            </tr></thead>
            <tbody>
            @forelse ($tickets as $t)
                <tr>
                    <td><a href="{{ route('tickets.show', $t->id) }}" class="fw-bold">{{ $t->ticket_no }}</a></td>
                    <td>{{ $t->customer->name ?? '-' }} <span class="text-secondary">({{ $t->customer->pppoe_username ?? '-' }})</span></td>
                    <td>{{ $t->customer->zone->name ?? '-' }}</td>
                    <td>{{ $t->category->name ?? '-' }}</td>
                    <td class="wrap" style="max-width:260px">{{ \Illuminate\Support\Str::limit($t->subject, 60) }}</td>
                    <td><span class="badge {{ $pri[$t->priority] ?? '' }}">{{ ucfirst($t->priority) }}</span></td>
                    <td><span class="badge {{ $sta[$t->status] ?? '' }}">{{ str_replace('_', ' ', ucfirst($t->status)) }}</span></td>
                    <td>{{ $t->assigned_to ?: '-' }}</td>
                    <td>{{ ($mode === 'history' ? $t->resolved_at : $t->created_at)?->format('d M, h:i A') }}</td>
                    @if ($mode === 'history')<td>{{ $t->resolved_by ?: '-' }}</td>@endif
                    <td class="text-end"><a href="{{ route('tickets.show', $t->id) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="11" class="text-center text-secondary py-4">Kono ticket nai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $tickets->links() }}</div>
</div>
@endsection

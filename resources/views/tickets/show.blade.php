@extends('layouts.admin')
@section('pretitle', 'Support & ticketing')
@section('title', $ticket->ticket_no)
@section('actions')
    <a href="{{ route('tickets.index') }}" class="btn">&larr; Back</a>
@endsection
@section('content')
@php
    $pri = ['urgent' => 'bg-red-lt', 'high' => 'bg-orange-lt', 'normal' => 'bg-blue-lt', 'low' => 'bg-secondary-lt'];
    $sta = ['open' => 'bg-yellow-lt', 'in_progress' => 'bg-azure-lt', 'resolved' => 'bg-green-lt', 'closed' => 'bg-secondary-lt'];
    $c = $ticket->customer;
@endphp
<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title">{{ $ticket->subject }}</h3>
                <div class="card-actions">
                    <span class="badge {{ $pri[$ticket->priority] ?? '' }}">{{ ucfirst($ticket->priority) }}</span>
                    <span class="badge {{ $sta[$ticket->status] ?? '' }}">{{ str_replace('_', ' ', ucfirst($ticket->status)) }}</span>
                </div>
            </div>
            <div class="card-body">
                <div class="datagrid mb-3">
                    <div class="datagrid-item"><div class="datagrid-title">Client</div><div class="datagrid-content"><a href="{{ route('customers.edit', $c) }}">{{ $c->name }}</a> ({{ $c->pppoe_username }})</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Phone</div><div class="datagrid-content">{{ $c->phone }}</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Zone / Package</div><div class="datagrid-content">{{ $c->zone->name ?? '-' }} / {{ $c->package->name ?? '-' }}</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Category</div><div class="datagrid-content">{{ $ticket->category->name ?? '-' }}</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Opened</div><div class="datagrid-content">{{ $ticket->created_at->format('d M Y, h:i A') }} ({{ $ticket->source === 'customer' ? 'customer' : 'admin' }}: {{ $ticket->opened_by }})</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Assigned</div><div class="datagrid-content">{{ $ticket->assigned_to ?: '-' }}</div></div>
                    @if ($ticket->resolved_at)
                        <div class="datagrid-item"><div class="datagrid-title">Resolved</div><div class="datagrid-content">{{ $ticket->resolved_at->format('d M Y, h:i A') }} ({{ $ticket->resolved_by }})</div></div>
                    @endif
                </div>
                @if ($ticket->description)<div style="white-space: pre-line">{{ $ticket->description }}</div>@endif
                @if ($ticket->resolution)<div class="alert alert-success mt-3 mb-0"><b>Resolution:</b> {{ $ticket->resolution }}</div>@endif
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="card-title">Conversation</h3></div>
            <div class="list-group list-group-flush">
                @forelse ($ticket->replies as $r)
                    <div class="list-group-item {{ $r->is_internal ? 'bg-yellow-lt' : '' }}">
                        <div class="d-flex justify-content-between">
                            <div class="fw-bold">{{ $r->author_name }} <span class="badge {{ $r->author_type === 'customer' ? 'bg-blue-lt' : 'bg-green-lt' }}">{{ $r->author_type === 'customer' ? 'Customer' : 'Staff' }}</span>
                                @if ($r->is_internal)<span class="badge bg-yellow-lt">Internal note</span>@endif</div>
                            <div class="text-secondary small">{{ $r->created_at->format('d M, h:i A') }}</div>
                        </div>
                        <div class="mt-1" style="white-space: pre-line">{{ $r->body }}</div>
                    </div>
                @empty
                    <div class="list-group-item text-secondary">Ekhono kono reply nai.</div>
                @endforelse
            </div>
            @if ($ticket->status !== 'closed')
                <form method="POST" action="{{ route('tickets.reply', $ticket->id) }}" class="card-footer">
                    @csrf
                    <textarea name="body" rows="3" class="form-control mb-2" placeholder="Reply likho..." required></textarea>
                    <div class="d-flex justify-content-between align-items-center">
                        <label class="form-check m-0"><input type="checkbox" name="is_internal" value="1" class="form-check-input"><span class="form-check-label">Internal note (customer dekhbe na)</span></label>
                        <button class="btn btn-primary">Send</button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <div class="col-lg-4">
        <form method="POST" action="{{ route('tickets.update', $ticket->id) }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">Update ticket</h3></div>
            <div class="card-body">
                @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
                <div class="mb-3"><label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        @foreach (['open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $k => $v)
                            <option value="{{ $k }}" @selected($ticket->status === $k)>{{ $v }}</option>
                        @endforeach
                    </select></div>
                <div class="mb-3"><label class="form-label">Priority</label>
                    <select name="priority" class="form-select">
                        @foreach (['low', 'normal', 'high', 'urgent'] as $p)<option value="{{ $p }}" @selected($ticket->priority === $p)>{{ ucfirst($p) }}</option>@endforeach
                    </select></div>
                <div class="mb-3"><label class="form-label">Category</label>
                    <select name="category_id" class="form-select"><option value="">-</option>
                        @foreach ($categories as $cat)<option value="{{ $cat->id }}" @selected($ticket->category_id == $cat->id)>{{ $cat->name }}</option>@endforeach
                    </select></div>
                <div class="mb-3"><label class="form-label">Assigned to</label>
                    <input name="assigned_to" value="{{ $ticket->assigned_to }}" list="staff-list" class="form-control">
                    <datalist id="staff-list">@foreach ($staff as $s)<option value="{{ $s }}">@endforeach</datalist></div>
                <div class="mb-3"><label class="form-label">Resolution (resolve korle likho)</label>
                    <textarea name="resolution" rows="3" class="form-control">{{ $ticket->resolution }}</textarea></div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Save</button></div>
        </form>
    </div>
</div>
@endsection

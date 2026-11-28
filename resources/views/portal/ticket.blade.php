@extends('layouts.customer')
@section('title', $ticket->ticket_no)
@section('content')
@php $b = ['open' => 'bg-yellow-lt', 'in_progress' => 'bg-azure-lt', 'resolved' => 'bg-green-lt', 'closed' => 'bg-secondary-lt'][$ticket->status] ?? ''; @endphp
<div class="card mb-3">
    <div class="card-header">
        <h3 class="card-title">{{ $ticket->subject }}</h3>
        <div class="card-actions"><span class="badge {{ $b }}">{{ str_replace('_', ' ', ucfirst($ticket->status)) }}</span></div>
    </div>
    <div class="card-body">
        <div class="text-secondary small mb-2">{{ $ticket->ticket_no }} · {{ $ticket->created_at->format('d M Y, h:i A') }} · {{ $ticket->category->name ?? 'General' }}</div>
        @if ($ticket->description)<div style="white-space: pre-line">{{ $ticket->description }}</div>@endif
        @if ($ticket->resolution && in_array($ticket->status, ['resolved', 'closed'], true))
            <div class="alert alert-success mt-3 mb-0"><b>Resolution:</b> {{ $ticket->resolution }}</div>
        @endif
    </div>
    <div class="list-group list-group-flush">
        @foreach ($ticket->replies as $r)
            <div class="list-group-item">
                <div class="d-flex justify-content-between">
                    <b>{{ $r->author_type === 'customer' ? 'You' : 'Support' }}</b>
                    <span class="text-secondary small">{{ $r->created_at->format('d M, h:i A') }}</span>
                </div>
                <div style="white-space: pre-line">{{ $r->body }}</div>
            </div>
        @endforeach
    </div>
    @if ($ticket->status !== 'closed')
        <form method="POST" action="{{ route('my.tickets.reply', $ticket->id) }}" class="card-footer">
            @csrf
            @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
            <textarea name="body" rows="3" class="form-control mb-2" placeholder="Reply likho..." required></textarea>
            <button class="btn btn-primary">Send</button>
        </form>
    @endif
</div>
<a href="{{ route('my.dashboard') }}" class="btn btn-outline-secondary">&larr; Back</a>
@endsection

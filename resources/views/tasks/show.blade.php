@extends('layouts.admin')
@section('pretitle', 'Task management')
@section('title', $task->title)
@section('actions')
    <a href="{{ route('tasks.index') }}" class="btn">&larr; Back</a>
@endsection
@section('content')
<div class="row row-cards">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Comments</h3></div>
            <div class="list-group list-group-flush">
                @forelse ($comments as $c)
                    <div class="list-group-item"><div class="d-flex justify-content-between"><b>{{ $c->author }}</b><span class="text-secondary small">{{ \Illuminate\Support\Carbon::parse($c->created_at)->format('d M, h:i A') }}</span></div>
                        <div style="white-space: pre-line">{{ $c->body }}</div></div>
                @empty
                    <div class="list-group-item text-secondary">Kono comment nai.</div>
                @endforelse
            </div>
            <form method="POST" action="{{ route('tasks.comment', $task->id) }}" class="card-footer">
                @csrf
                <textarea name="body" rows="2" class="form-control mb-2" placeholder="Comment likho..." required></textarea>
                <button class="btn btn-primary">Add comment</button>
            </form>
        </div>
    </div>
    <div class="col-lg-5">
        <form method="POST" action="{{ route('tasks.update', $task->id) }}" class="card mb-3">
            @csrf
            <div class="card-header"><h3 class="card-title">Edit task</h3></div>
            <div class="card-body">
                @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
                <div class="mb-2"><label class="form-label">Title</label><input name="title" value="{{ $task->title }}" class="form-control" required></div>
                <div class="mb-2"><label class="form-label">Details</label><textarea name="description" rows="3" class="form-control">{{ $task->description }}</textarea></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label">Status</label><select name="status" class="form-select">@foreach ($statuses as $k => $v)<option value="{{ $k }}" @selected($task->status === $k)>{{ $v }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="form-label">Priority</label><select name="priority" class="form-select">@foreach (['low', 'normal', 'high', 'urgent'] as $p)<option value="{{ $p }}" @selected($task->priority === $p)>{{ ucfirst($p) }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="form-label">Due date</label><input type="date" name="due_date" value="{{ $task->due_date }}" class="form-control"></div>
                    <div class="col-6"><label class="form-label">Assignee</label><select name="employee_id" class="form-select"><option value="">-</option>@foreach ($employees as $e)<option value="{{ $e->id }}" @selected($task->employee_id == $e->id)>{{ $e->name }}</option>@endforeach</select></div>
                </div>
                <div class="text-secondary small">Created by {{ $task->created_by }} · {{ \Illuminate\Support\Carbon::parse($task->created_at)->format('d M Y') }}@if ($task->completed_at) · Done {{ \Illuminate\Support\Carbon::parse($task->completed_at)->format('d M Y') }}@endif</div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Save</button></div>
        </form>
        <form method="POST" action="{{ route('tasks.destroy', $task->id) }}" onsubmit="return confirm('Task delete korbe?')">@csrf @method('DELETE')<button class="btn btn-outline-danger w-100">Delete task</button></form>
    </div>
</div>
@endsection

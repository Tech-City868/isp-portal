@extends('layouts.admin')
@section('pretitle', 'Support & ticketing')
@section('title', 'Open support ticket')
@section('content')
<div class="row"><div class="col-lg-7">
    <form method="POST" action="{{ route('tickets.store') }}" class="card">
        @csrf
        <div class="card-body">
            @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Client (PPPoE ID, code ba phone)</label>
                    <input name="client" value="{{ old('client', $prefill) }}" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">Category</label>
                    <select name="category_id" class="form-select"><option value="">-</option>
                        @foreach ($categories->where('is_active', true) as $c)<option value="{{ $c->id }}" @selected(old('category_id') == $c->id)>{{ $c->name }}</option>@endforeach
                    </select></div>
                <div class="col-12"><label class="form-label">Subject</label>
                    <input name="subject" value="{{ old('subject') }}" class="form-control" maxlength="200" required></div>
                <div class="col-12"><label class="form-label">Details</label>
                    <textarea name="description" rows="4" class="form-control">{{ old('description') }}</textarea></div>
                <div class="col-md-6"><label class="form-label">Priority</label>
                    <select name="priority" class="form-select">
                        @foreach (['low', 'normal', 'high', 'urgent'] as $p)<option value="{{ $p }}" @selected(old('priority', 'normal') === $p)>{{ ucfirst($p) }}</option>@endforeach
                    </select></div>
                <div class="col-md-6"><label class="form-label">Assigned to (staff nam)</label>
                    <input name="assigned_to" value="{{ old('assigned_to') }}" list="staff-list" class="form-control">
                    <datalist id="staff-list">@foreach ($staff as $s)<option value="{{ $s }}">@endforeach</datalist></div>
            </div>
        </div>
        <div class="card-footer text-end">
            <a href="{{ route('tickets.index') }}" class="btn btn-link">Cancel</a>
            <button class="btn btn-primary">Open ticket</button>
        </div>
    </form>
</div></div>
@endsection

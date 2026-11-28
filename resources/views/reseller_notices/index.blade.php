@extends('layouts.admin')
@section('pretitle', 'MAC reseller')
@section('title', 'Reseller notices')
@section('content')
<div class="row row-cards">
    <div class="col-lg-5">
        <form method="POST" action="{{ route('reseller-notices.store') }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">New notice</h3></div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="mb-3"><label class="form-label">Title</label>
                    <input name="title" value="{{ old('title') }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Message</label>
                    <textarea name="body" rows="5" class="form-control" required>{{ old('body') }}</textarea></div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Publish</button></div>
        </form>
    </div>
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><h3 class="card-title">All notices</h3></div>
            <div class="list-group list-group-flush">
                @forelse ($notices as $n)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between align-items-start gap-3">
                            <div>
                                <div class="fw-bold">{{ $n->title }} <span class="badge {{ $n->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $n->is_active ? 'Visible' : 'Hidden' }}</span></div>
                                <div class="text-secondary small">{{ $n->created_at->format('d M Y, h:i A') }}</div>
                                <div class="mt-1" style="white-space: pre-line">{{ $n->body }}</div>
                            </div>
                            <div class="d-flex gap-1">
                                <form method="POST" action="{{ route('reseller-notices.toggle', $n) }}">@csrf<button class="btn btn-sm btn-outline-secondary">{{ $n->is_active ? 'Hide' : 'Show' }}</button></form>
                                <form method="POST" action="{{ route('reseller-notices.destroy', $n) }}" onsubmit="return confirm('Notice muchbe?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-secondary">Ekhono kono notice nai.</div>
                @endforelse
            </div>
            <div class="card-footer">{{ $notices->links() }}</div>
        </div>
    </div>
</div>
@endsection

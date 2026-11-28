@extends('layouts.admin')
@section('pretitle', 'Support & ticketing')
@section('title', 'Support category')
@section('content')
<div class="row row-cards">
    <div class="col-lg-4">
        <form method="POST" action="{{ route('ticket-categories.store') }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">Add category</h3></div>
            <div class="card-body">
                @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
                <label class="form-label">Name</label>
                <input name="name" value="{{ old('name') }}" class="form-control" placeholder="Jemon: Link down, Slow speed, Billing" required>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Add</button></div>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Categories</h3></div>
            <div class="list-group list-group-flush">
                @forelse ($items as $it)
                    <div class="list-group-item">
                        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                            <form method="POST" action="{{ route('ticket-categories.update', $it) }}" class="d-flex flex-wrap gap-2 align-items-center">
                                @csrf @method('PUT')
                                <input name="name" value="{{ $it->name }}" class="form-control form-control-sm" style="width:240px" required>
                                <label class="form-check m-0"><input type="checkbox" name="is_active" value="1" class="form-check-input" @checked($it->is_active)><span class="form-check-label">Active</span></label>
                                <span class="badge bg-secondary-lt">{{ $it->tickets_count }} ticket</span>
                                <button class="btn btn-sm btn-outline-primary">Save</button>
                            </form>
                            <form method="POST" action="{{ route('ticket-categories.destroy', $it) }}" onsubmit="return confirm('Delete korbe?')">
                                @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-secondary">Ekhono kono category nai.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

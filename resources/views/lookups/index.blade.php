@extends('layouts.admin')
@section('pretitle', 'Configuration')
@section('title', $cfg['label'])
@section('content')
<div class="row row-cards">
    <div class="col-lg-4">
        <form method="POST" action="{{ route('lookups.store', $type) }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">Add {{ strtolower($cfg['label']) }}</h3></div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                @if ($parentCfg)
                    <div class="mb-3"><label class="form-label">{{ $parentCfg['label'] }}</label>
                        <select name="parent_id" class="form-select" required>
                            <option value="">Select</option>
                            @foreach ($parents as $p)
                                <option value="{{ $p->id }}" @selected(old('parent_id', $filter) == $p->id)>{{ $p->name }}</option>
                            @endforeach
                        </select>
                        @if ($parents->isEmpty())<div class="form-hint text-danger">Age {{ strtolower($parentCfg['label']) }} add koro.</div>@endif
                    </div>
                @endif
                <div class="mb-3"><label class="form-label">Name</label>
                    <input name="name" value="{{ old('name') }}" class="form-control" required></div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Add</button></div>
        </form>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ $cfg['label'] }} list</h3>
                @if ($parentCfg)
                    <div class="card-actions">
                        <form method="GET">
                            <select name="parent" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">All {{ strtolower($parentCfg['label']) }}</option>
                                @foreach ($parents as $p)
                                    <option value="{{ $p->id }}" @selected((string) $filter === (string) $p->id)>{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                @endif
            </div>
            <div class="list-group list-group-flush">
                @forelse ($items as $it)
                    <div class="list-group-item">
                        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                            <form method="POST" action="{{ route('lookups.update', [$type, $it]) }}" class="d-flex flex-wrap gap-2 align-items-center">
                                @csrf @method('PUT')
                                <input name="name" value="{{ $it->name }}" class="form-control form-control-sm" style="width:200px" required>
                                @if ($parentCfg)
                                    <select name="parent_id" class="form-select form-select-sm" style="width:180px" required>
                                        @foreach ($parents as $p)
                                            <option value="{{ $p->id }}" @selected($it->parent_id == $p->id)>{{ $p->name }}</option>
                                        @endforeach
                                    </select>
                                @endif
                                <label class="form-check m-0"><input type="checkbox" name="is_active" value="1" class="form-check-input" @checked($it->is_active)><span class="form-check-label">Active</span></label>
                                <span class="badge bg-secondary-lt">{{ $counts[$it->id] ?? 0 }} client</span>
                                <button class="btn btn-sm btn-outline-primary">Save</button>
                            </form>
                            <form method="POST" action="{{ route('lookups.destroy', [$type, $it]) }}" onsubmit="return confirm('Delete korbe?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-secondary">Ekhono kichu nai.</div>
                @endforelse
            </div>
            <div class="card-footer">{{ $items->links() }}</div>
        </div>
    </div>
</div>
@endsection

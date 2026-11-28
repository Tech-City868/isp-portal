@extends('layouts.admin')
@section('pretitle', $cfg['group'] ?? 'HR & Payroll')
@section('title', $cfg['label'])
@section('content')
<div class="row row-cards">
    <div class="col-lg-4">
        <form method="POST" action="{{ route($prefix . '.masters.store', $master) }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">Add {{ strtolower($cfg['label']) }}</h3></div>
            <div class="card-body">
                @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
                @foreach ($cfg['fields'] as $f)
                    <div class="mb-3"><label class="form-label">{{ $f['label'] }}</label>
                        @include('masters.field', ['f' => $f, 'value' => old($f['key']), 'options' => $options[$f['key']] ?? []])</div>
                @endforeach
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Add</button></div>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ $cfg['label'] }} list</h3></div>
            <div class="list-group list-group-flush">
                @forelse ($items as $it)
                    <div class="list-group-item">
                        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                            <form method="POST" action="{{ route($prefix . '.masters.update', [$master, $it->id]) }}" class="d-flex flex-wrap gap-2 align-items-center">
                                @csrf @method('PUT')
                                @foreach ($cfg['fields'] as $f)
                                    @include('masters.field', ['f' => $f, 'value' => $it->{$f['key']}, 'options' => $options[$f['key']] ?? [], 'small' => true])
                                @endforeach
                                <label class="form-check m-0"><input type="checkbox" name="is_active" value="1" class="form-check-input" @checked($it->is_active)><span class="form-check-label">Active</span></label>
                                <span class="badge bg-secondary-lt">{{ $counts[$it->id] ?? 0 }} use</span>
                                <button class="btn btn-sm btn-outline-primary">Save</button>
                            </form>
                            <form method="POST" action="{{ route($prefix . '.masters.destroy', [$master, $it->id]) }}" onsubmit="return confirm('Delete korbe?')">
                                @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-secondary">Ekhono kichu nai.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

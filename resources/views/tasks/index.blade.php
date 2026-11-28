@extends('layouts.admin')
@section('pretitle', 'Task management')
@section('title', 'Tasks')
@section('content')
@php $pb = ['urgent' => 'bg-red-lt', 'high' => 'bg-orange-lt', 'normal' => 'bg-blue-lt', 'low' => 'bg-secondary-lt']; @endphp
<div class="row g-2 mb-3">
    <div class="col-6 col-lg-3"><x-tile size="sm" label="To do" :value="number_format($c->todo)" color="cyan" icon="clipboard" caption="Notun task" :href="route('tasks.index', ['status' => 'todo'])" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="In progress" :value="number_format($c->prog)" color="teal" icon="refresh" caption="Kaj cholche" :href="route('tasks.index', ['status' => 'in_progress'])" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Overdue" :value="number_format($c->overdue)" color="red" icon="alert" caption="Due date pare gese" :href="route('tasks.index', ['overdue' => 1])" /></div>
    <div class="col-6 col-lg-3"><x-tile size="sm" label="Done (this month)" :value="number_format($c->done_m)" color="purple" icon="check-circle" caption="Sesh hoyeche" :href="route('tasks.index', ['status' => 'done'])" /></div>
</div>
<div class="row row-cards">
    <div class="col-lg-4">
        <form method="POST" action="{{ route('tasks.store') }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">New task</h3></div>
            <div class="card-body">
                @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
                <div class="mb-2"><label class="form-label">Title</label><input name="title" value="{{ old('title') }}" class="form-control" maxlength="200" required></div>
                <div class="mb-2"><label class="form-label">Details</label><textarea name="description" rows="3" class="form-control">{{ old('description') }}</textarea></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label">Priority</label><select name="priority" class="form-select">
                        @foreach (['low', 'normal', 'high', 'urgent'] as $p)<option value="{{ $p }}" @selected(old('priority', 'normal') === $p)>{{ ucfirst($p) }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="form-label">Due date</label><input type="date" name="due_date" value="{{ old('due_date') }}" class="form-control"></div>
                </div>
                <div class="mb-2"><label class="form-label">Assign to</label><select name="employee_id" class="form-select"><option value="">-</option>
                    @foreach ($employees as $e)<option value="{{ $e->id }}" @selected(old('employee_id') == $e->id)>{{ $e->name }}</option>@endforeach</select></div>
                <label class="form-check"><input type="checkbox" name="notify" value="1" class="form-check-input"><span class="form-check-label">Assignee ke SMS pathao</span></label>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Add task</button></div>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body border-bottom py-3">
                <form method="GET" class="row g-2">
                    <div class="col-md-3"><input name="q" value="{{ $q }}" class="form-control" placeholder="Title"></div>
                    <div class="col-md-3"><select name="status" class="form-select"><option value="open" @selected($status === 'open')>Open</option>
                        @foreach ($statuses as $k => $v)<option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>@endforeach<option value="all" @selected($status === 'all')>All</option></select></div>
                    <div class="col-md-3"><select name="employee" class="form-select"><option value="">All assignee</option>
                        @foreach ($employees as $e)<option value="{{ $e->id }}" @selected((string) $emp === (string) $e->id)>{{ $e->name }}</option>@endforeach</select></div>
                    <div class="col-md-2"><select name="priority" class="form-select"><option value="">Priority</option>
                        @foreach (['urgent', 'high', 'normal', 'low'] as $p)<option value="{{ $p }}" @selected($pri === $p)>{{ ucfirst($p) }}</option>@endforeach</select></div>
                    <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter table-compact">
                    <thead><tr><th>Task</th><th>Assignee</th><th>Priority</th><th>Due</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($tasks as $t)
                        @php $late = $t->due_date && $t->due_date < today()->toDateString() && in_array($t->status, ['todo', 'in_progress'], true); @endphp
                        <tr>
                            <td class="wrap" style="max-width:260px"><a href="{{ route('tasks.show', $t->id) }}" class="fw-bold">{{ $t->title }}</a></td>
                            <td>{{ $t->assignee ?: '-' }}</td>
                            <td><span class="badge {{ $pb[$t->priority] ?? '' }}">{{ ucfirst($t->priority) }}</span></td>
                            <td class="{{ $late ? 'text-red fw-bold' : '' }}">{{ $t->due_date ? \Illuminate\Support\Carbon::parse($t->due_date)->format('d M Y') : '-' }}</td>
                            <td>
                                <form method="POST" action="{{ route('tasks.status', $t->id) }}">@csrf
                                    <select name="status" class="form-select form-select-sm" style="width:130px" onchange="this.form.submit()">
                                        @foreach ($statuses as $k => $v)<option value="{{ $k }}" @selected($t->status === $k)>{{ $v }}</option>@endforeach
                                    </select></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-4">Kono task nai.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">{{ $tasks->links() }}</div>
        </div>
    </div>
</div>
@endsection

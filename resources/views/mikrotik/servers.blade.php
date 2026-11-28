@extends('layouts.admin')
@section('pretitle', 'MikroTik server')
@section('title', 'Server')
@section('actions')
    <a href="{{ route('mikrotik.profiles') }}" class="btn btn-navy">Package profile</a>
    <button class="btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#add-server"><x-icon name="plus" /> Server</button>
@endsection
@section('content')
@if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
@if ($pending !== null)
    <div class="alert {{ $pending > 50 || $failed > 0 ? 'alert-warning' : 'alert-info' }}" role="alert">
        Queue: <b>{{ $pending }}</b> ta kaj pending, <b>{{ $failed }}</b> ta failed. Worker chalu na thakle kono user router e jabe na:
        <code>php artisan queue:work --queue=router,default --tries=3</code>
    </div>
@endif
<div class="collapse {{ old('_form') === 'new' ? 'show' : '' }}" id="add-server">
    <form method="POST" action="{{ route('mikrotik.servers.store') }}" class="card mb-3">
        @csrf<input type="hidden" name="_form" value="new">
        <div class="card-header"><h3 class="card-title">Add server (router)</h3></div>
        <div class="card-body"><div class="row g-3">
            <div class="col-md-3"><label class="form-label">Server name</label><input name="name" value="{{ old('name') }}" class="form-control" placeholder="TECH_CITY_DIST_RT" required></div>
            <div class="col-md-3"><label class="form-label">Server IP</label><input name="ip" value="{{ old('ip') }}" class="form-control" placeholder="103.166.24.17" required></div>
            <div class="col-md-2"><label class="form-label">API port</label><input type="number" name="api_port" value="{{ old('api_port', 8728) }}" class="form-control" required></div>
            <div class="col-md-2"><label class="form-label">Timeout (sec)</label><input type="number" name="api_timeout" value="{{ old('api_timeout', 10) }}" class="form-control" required></div>
            <div class="col-md-2 d-flex align-items-end"><label class="form-check mb-2"><input type="checkbox" name="api_ssl" value="1" class="form-check-input" @checked(old('api_ssl'))><span class="form-check-label">API-SSL</span></label></div>
            <div class="col-md-3"><label class="form-label">API username</label><input name="api_username" value="{{ old('api_username') }}" class="form-control" autocomplete="off" required></div>
            <div class="col-md-3"><label class="form-label">API password</label><input type="password" name="api_password" class="form-control" autocomplete="new-password" required></div>
            <div class="col-md-3"><label class="form-label">Template profile</label><input name="template_profile" value="{{ old('template_profile', 'default') }}" class="form-control"><div class="form-hint">Notun profile ei profile theke copy hoy</div></div>
            <div class="col-md-3"><label class="form-label">Description</label><input name="description" value="{{ old('description') }}" class="form-control"></div>
        </div></div>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <span class="text-secondary small">Save korle auto connect test hobe. API user er command: save er por <b>Script</b>.</span>
            <button class="btn btn-primary">Add & test</button>
        </div>
    </form>
</div>

<div class="card mb-3">
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr><th>#</th><th>Server name</th><th>Server IP</th><th>Username</th><th>Port</th><th>Clients</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            @forelse ($servers as $i => $s)
                @php $x = $seen[$s->ip] ?? null; @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><div class="fw-bold">{{ $s->name }}</div>
                        @if ($s->last_status === 'ok')<div class="text-green small">Mikrotik Connected <span title="{{ $s->last_message }}"><x-icon name="info" /></span></div>
                        @elseif ($s->last_status === 'fail')<div class="text-red small">Mikrotik Is InActive <span title="{{ $s->last_message }}"><x-icon name="info" /></span></div>
                        @else<div class="text-secondary small">Test kora hoyni</div>@endif
                        @if ($s->last_checked_at)<div class="text-secondary" style="font-size:.7rem">{{ \Illuminate\Support\Carbon::parse($s->last_checked_at)->diffForHumans() }}</div>@endif</td>
                    <td>{{ $s->ip }}</td>
                    <td>{{ $s->api_username ?: '-' }}</td>
                    <td>{{ $s->api_port }}{{ $s->api_ssl ? ' (SSL)' : '' }}</td>
                    <td>{{ $clients[$s->name] ?? 0 }}<div class="text-secondary small">{{ $x ? (int) $x->open_n : 0 }} online</div>
                        @if (($errCount[$s->name] ?? 0) > 0)<div class="text-red small">{{ $errCount[$s->name] }} sync error</div>@endif</td>
                    <td><form method="POST" action="{{ route('mikrotik.servers.toggle', $s->id) }}">@csrf
                        <label class="form-check form-switch m-0"><input type="checkbox" class="form-check-input" @checked($s->is_active) onchange="this.form.submit()"></label></form></td>
                    <td class="text-nowrap">
                        <form method="POST" action="{{ route('mikrotik.servers.test', $s->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-primary">Test</button></form>
                        <form method="POST" action="{{ route('mikrotik.servers.poll', $s->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-secondary" title="Online session ekhon ano">Poll</button></form>
                        <form method="POST" action="{{ route('mikrotik.servers.sync', $s->id) }}" class="d-inline" onsubmit="return confirm('Ei router e shob client er secret push hobe (password, profile, enable/disable set hobe, router e thakle bodle jabe). Age 2-3 test user diye check korecho?')">@csrf<button class="btn btn-sm btn-outline-warning">Sync clients</button></form>
                        <form method="POST" action="{{ route('import.fetch') }}" class="d-inline" onsubmit="return confirm('Router theke shob PPPoE secret enne preview dekhabe. Continue?')">@csrf<input type="hidden" name="server_id" value="{{ $s->id }}"><button class="btn btn-sm btn-outline-success">Import users</button></form>
                        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#edit-{{ $s->id }}">Edit</button>
                        <a href="{{ route('mikrotik.servers.script', $s->id) }}" class="btn btn-sm btn-navy">Script</a>
                    </td>
                </tr>
                <tr class="collapse" id="edit-{{ $s->id }}"><td colspan="8" class="bg-azure-lt">
                    <form method="POST" action="{{ route('mikrotik.servers.update', $s->id) }}" class="row g-2 align-items-end p-2">
                        @csrf @method('PUT')
                        <div class="col-md-2"><label class="form-label small">Name</label><input name="name" value="{{ $s->name }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-2"><label class="form-label small">IP</label><input name="ip" value="{{ $s->ip }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-1"><label class="form-label small">Port</label><input type="number" name="api_port" value="{{ $s->api_port }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-1"><label class="form-label small">Timeout</label><input type="number" name="api_timeout" value="{{ $s->api_timeout }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-2"><label class="form-label small">API user</label><input name="api_username" value="{{ $s->api_username }}" class="form-control form-control-sm"></div>
                        <div class="col-md-2"><label class="form-label small">API password</label><input type="password" name="api_password" class="form-control form-control-sm" placeholder="faka = ager ta" autocomplete="new-password"></div>
                        <div class="col-md-2"><label class="form-label small">Template profile</label><input name="template_profile" value="{{ $s->template_profile }}" class="form-control form-control-sm"></div>
                        <div class="col-md-3"><label class="form-label small">Description</label><input name="description" value="{{ $s->description }}" class="form-control form-control-sm"></div>
                        <div class="col-md-2"><label class="form-check"><input type="checkbox" name="api_ssl" value="1" class="form-check-input" @checked($s->api_ssl)><span class="form-check-label">API-SSL</span></label></div>
                        <div class="col-auto"><button class="btn btn-sm btn-primary">Save</button></div>
                    </form>
                    <form method="POST" action="{{ route('mikrotik.servers.destroy', $s->id) }}" class="px-2 pb-2" onsubmit="return confirm('Server delete korbe?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete server</button></form>
                </td></tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-4">Ekhono kono server add kora nai. Upore <b>+ Server</b> chapo.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer text-secondary small"><b>Poll</b> roj minute auto hoy (Online page er jonno). Client add/edit/suspend/delete e router e auto push hoy (queue e).</div>
</div>

<div class="card"><div class="card-header"><h3 class="card-title">Router sync error (shesh 15 ta)</h3></div>
    <div class="table-responsive"><table class="table card-table table-vcenter table-compact">
        <thead><tr><th>Client</th><th>PPPoE ID</th><th>Server</th><th>Error</th></tr></thead>
        <tbody>
        @forelse ($syncErrors as $e)
            <tr><td>{{ $e->name }}</td><td>{{ $e->pppoe_username }}</td><td>{{ $e->router }}</td><td class="wrap text-red">{{ $e->router_sync_error }}</td></tr>
        @empty
            <tr><td colspan="4" class="text-center text-secondary py-3">Kono sync error nai.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection

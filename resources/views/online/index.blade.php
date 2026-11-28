@extends('layouts.admin')
@section('title', 'Online users')
@section('actions')
    <a href="{{ route('online.index') }}" class="btn btn-outline-secondary btn-sm">Refresh</a>
@endsection
@section('content')
<div class="mb-3 h3">Online now: <span class="text-green">{{ number_format($online) }}</span></div>
@if ($errors->has('disconnect'))
    <div class="alert alert-danger" role="alert">{{ $errors->first('disconnect') }}</div>
@endif
<div class="card">
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Customer</th><th>PPPoE ID</th><th>IP</th><th>Router</th><th>Uptime</th><th>Download</th><th>Upload</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            @forelse ($sessions as $s)
                <tr>
                    <td class="fw-bold">{{ $s->name ?? '-' }}</td>
                    <td>{{ $s->username }}</td>
                    <td>{{ $s->framedipaddress }}</td>
                    <td>{{ $s->nasipaddress }}</td>
                    <td>{{ \App\Services\Usage::duration($s->up_sec) }}</td>
                    <td>{{ \App\Services\Usage::bytes($s->acctoutputoctets) }}</td>
                    <td>{{ \App\Services\Usage::bytes($s->acctinputoctets) }}</td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('online.disconnect') }}" class="d-inline" onsubmit="return confirm('{{ $s->username }} ke disconnect korbe?')">
                            @csrf
                            <input type="hidden" name="username" value="{{ $s->username }}">
                            <button class="btn btn-sm btn-outline-danger">Disconnect</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-4">Ekhon kono online user nai (ba router ekhono RADIUS accounting pathacche na).</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $sessions->links() }}</div>
</div>
@endsection

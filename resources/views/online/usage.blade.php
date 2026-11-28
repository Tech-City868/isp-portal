@extends('layouts.admin')
@section('title', 'Usage')
@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="row g-2">
            <div class="col-md-3"><input type="month" name="month" value="{{ $month }}" class="form-control"></div>
            <div class="col-md-4"><input name="q" value="{{ $q }}" class="form-control" placeholder="Name, phone, PPPoE ID"></div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Customer</th><th>PPPoE ID</th><th>Download</th><th>Upload</th><th>Total</th><th>Sessions</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td class="fw-bold">{{ $r->name ?? '-' }}</td>
                    <td>{{ $r->username }}</td>
                    <td>{{ \App\Services\Usage::bytes($r->down) }}</td>
                    <td>{{ \App\Services\Usage::bytes($r->up) }}</td>
                    <td class="fw-bold">{{ \App\Services\Usage::bytes($r->down + $r->up) }}</td>
                    <td>{{ $r->sessions }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4">Ei mashe kono usage data nai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center">
        <span class="text-secondary small">Session je mashe shuru hoyeche, sei mashe dhora hoy.</span>
        {{ $rows->links() }}
    </div>
</div>
@endsection

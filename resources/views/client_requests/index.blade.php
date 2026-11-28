@extends('layouts.admin')
@section('pretitle', 'Client')
@section('title', 'New request')
@section('content')
<div class="row row-cards">
    <div class="col-lg-4">
        <form method="POST" action="{{ route('client-requests.store') }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">New connection request</h3></div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="mb-3"><label class="form-label">Name</label><input name="name" value="{{ old('name') }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Phone</label><input name="phone" value="{{ old('phone') }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Address</label><input name="address" value="{{ old('address') }}" class="form-control"></div>
                <div class="mb-3"><label class="form-label">Package (optional)</label>
                    <select name="package_id" class="form-select">
                        <option value="">-</option>
                        @foreach ($packages as $p)<option value="{{ $p->id }}" @selected(old('package_id') == $p->id)>{{ $p->name }}</option>@endforeach
                    </select></div>
                <div class="mb-3"><label class="form-label">Note</label><input name="note" value="{{ old('note') }}" class="form-control"></div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Add request</button></div>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Requests</h3>
                <div class="card-actions">
                    <form method="GET"><select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach (['pending' => 'Pending', 'done' => 'Done (client created)', 'rejected' => 'Rejected', 'all' => 'All'] as $k => $v)
                            <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
                        @endforeach
                    </select></form>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Date</th><th>Name</th><th>Phone</th><th>Package</th><th>Note</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <td>{{ $r->created_at->format('d M Y') }}</td>
                            <td class="fw-bold">{{ $r->name }}<div class="text-secondary small fw-normal">{{ $r->address }}</div></td>
                            <td>{{ $r->phone }}</td>
                            <td>{{ $r->package->name ?? '-' }}</td>
                            <td class="wrap">{{ $r->note ?: '-' }}</td>
                            <td>@php $b = ['pending' => 'bg-yellow-lt', 'done' => 'bg-green-lt', 'rejected' => 'bg-red-lt'][$r->status] ?? 'bg-secondary-lt'; @endphp
                                <span class="badge {{ $b }}">{{ $r->status === 'done' ? 'Client created' : ucfirst($r->status) }}</span></td>
                            <td class="text-end">
                                @if ($r->status === 'pending')
                                    <a href="{{ route('customers.create', ['request' => $r->id]) }}" class="btn btn-sm btn-success">Create client</a>
                                    <form method="POST" action="{{ route('client-requests.reject', $r) }}" class="d-inline" onsubmit="return confirm('Reject korbe?')">@csrf<button class="btn btn-sm btn-outline-danger">Reject</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-4">Kono request nai.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">{{ $rows->links() }}</div>
        </div>
    </div>
</div>
@endsection

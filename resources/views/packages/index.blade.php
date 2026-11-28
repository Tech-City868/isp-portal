@extends('layouts.admin')
@section('title', 'Packages')
@section('actions')
    <a href="{{ route('packages.create') }}" class="btn btn-primary btn-sm">+ New package</a>
@endsection
@section('content')
<div class="card">
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Name</th><th>Speed (Down/Up)</th><th>Price</th><th>Customers</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            @forelse ($packages as $p)
                <tr>
                    <td class="fw-bold">{{ $p->name }}</td>
                    <td>{{ $p->download_mbps }}M / {{ $p->upload_mbps }}M</td>
                    <td>৳ {{ number_format($p->price) }}</td>
                    <td>{{ $p->customers_count }}</td>
                    <td><span class="badge {{ $p->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $p->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="text-end"><a href="{{ route('packages.edit', $p) }}" class="btn btn-sm btn-outline-primary">Edit</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4">Ekhono kono package nai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

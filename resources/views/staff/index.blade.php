@extends('layouts.admin')
@section('pretitle', 'Administration')
@section('title', 'Staff users & permissions')

@section('actions')
    <a href="{{ route('staff.create') }}" class="btn btn-primary text-nowrap">
        <x-icon name="plus" /> Add staff
    </a>
@endsection

@push('styles')
<style>
    .staff-perm-list {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        max-width: 440px;
    }
    .staff-perm-list .badge {
        white-space: nowrap;
        margin: 0 !important;
    }
    .staff-action-block {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
        flex-wrap: nowrap;
        white-space: nowrap;
    }
    .staff-action-block form {
        display: inline-flex;
        margin: 0;
    }
    .staff-action-block .btn,
    .staff-action-block button {
        white-space: nowrap;
        flex-shrink: 0;
    }
</style>
@endpush

@section('content')
<div class="card mb-3">
    <div class="card-header">
        <h3 class="card-title">Super Admin</h3>
    </div>
    <div class="card-body py-2">
        <div class="d-flex flex-wrap gap-2">
            @foreach ($superAdmins as $sa)
                <span class="badge bg-blue-lt text-nowrap">{{ $sa->name }} ({{ $sa->email }})</span>
            @endforeach
        </div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead>
                <tr>
                    <th class="text-nowrap">Name</th>
                    <th class="text-nowrap">Email / Phone</th>
                    <th class="text-nowrap">Permissions</th>
                    <th class="text-nowrap">Status</th>
                    <th class="text-end text-nowrap">Action</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($staff as $s)
                @php
                    $perms = $s->permissions ?? [];
                    $labels = collect($perms)->map(fn ($k) => $modules[$k]['label'] ?? $k)->values();
                @endphp
                <tr>
                    <td class="fw-bold text-nowrap">{{ $s->name }}</td>
                    <td class="text-nowrap">
                        <div>{{ $s->email }}</div>
                        @if ($s->phone)
                            <div class="text-secondary small">{{ $s->phone }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="staff-perm-list">
                            @forelse ($labels as $lbl)
                                <span class="badge bg-azure-lt">{{ $lbl }}</span>
                            @empty
                                <span class="text-secondary small text-nowrap">Dashboard only</span>
                            @endforelse
                        </div>
                    </td>
                    <td class="text-nowrap">
                        <span class="badge {{ $s->is_active ? 'bg-green-lt' : 'bg-red-lt' }}">
                            {{ $s->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="text-end text-nowrap">
                        <div class="staff-action-block">
                            <a href="{{ route('staff.edit', $s) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <form method="POST" action="{{ route('staff.toggle', $s) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $s->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                    {{ $s->is_active ? 'Disable' : 'Enable' }}
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-secondary py-4">Ekhono kono staff user add kora hoyni.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">
        {{ $staff->links() }}
    </div>
</div>
@endsection

<style>
.staff-users-table th, .staff-users-table td { vertical-align: middle; }
.staff-users-table .perm-list { display: flex; flex-wrap: wrap; gap: 4px; max-width: 420px; }
.staff-users-table .perm-list .badge { white-space: nowrap; }
.staff-users-table .action-group { display: inline-flex; align-items: center; gap: 6px; flex-wrap: nowrap; white-space: nowrap; }
.staff-users-table .action-group form { margin: 0; display: inline-flex; }
.staff-users-table .action-group .btn, .staff-users-table .action-group button { white-space: nowrap; flex-shrink: 0; }
</style>
@extends('layouts.admin')
@section('pretitle', 'Administration')
@section('title', 'Staff users & permissions')
@section('actions')
    <a href="{{ route('staff.create') }}" class="btn btn-primary text-nowrap"><x-icon name="plus" /> Add staff</a>
@endsection
@section('content')
<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Super Admin</h3></div>
    <div class="card-body py-2">
        @foreach ($superAdmins as $sa)
            <span class="badge bg-blue-lt me-1">{{ $sa->name }} ({{ $sa->email }})</span>
        @endforeach
    </div>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table card-table table-vcenter staff-users-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email / Phone</th>
                    <th>Permissions</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($staff as $s)
                @php
                    $perms = $s->permissions ?? [];
                    $labels = collect($perms)->map(fn ($k) => $modules[$k]['label'] ?? $k)->values();
                @endphp
                <tr>
                    <td class="fw-bold">{{ $s->name }}</td>
                    <td>
                        <div>{{ $s->email }}</div>
                        @if ($s->phone)<div class="text-secondary small">{{ $s->phone }}</div>@endif
                    </td>
                    <td style="max-width:420px">
                        @forelse ($labels as $lbl)
                            <span class="badge bg-azure-lt mb-1">{{ $lbl }}</span>
                        @empty
                            <span class="text-secondary small">Dashboard only</span>
                        @endforelse
                    </td>
                    <td>
                        <span class="badge {{ $s->is_active ? 'bg-green-lt' : 'bg-red-lt' }}">
                            {{ $s->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1">
                            <a href="{{ route('staff.edit', $s) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <form method="POST" action="{{ route('staff.toggle', $s) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $s->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                    {{ $s->is_active ? 'Disable' : 'Enable' }}
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-4">Ekhono kono staff user add kora hoyni.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $staff->links() }}</div>
</div>
@endsection

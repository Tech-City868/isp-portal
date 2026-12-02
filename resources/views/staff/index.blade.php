<style>
.staff-table-wrap { overflow-x: auto; }
.staff-clean-table { table-layout: auto !important; width: 100% !important; border-collapse: separate; border-spacing: 0 6px; }
.staff-clean-table th, .staff-clean-table td { vertical-align: middle !important; white-space: nowrap; padding: 10px 12px !important; }
.staff-clean-table td.staff-perm-cell { white-space: normal !important; min-width: 240px; max-width: 460px; }
.staff-perm-box { display: flex; flex-wrap: wrap; gap: 5px; align-items: center; }
.staff-perm-box .badge { white-space: nowrap !important; display: inline-flex; align-items: center; }
.staff-action-box { display: inline-flex; align-items: center; justify-content: flex-end; gap: 6px; flex-wrap: nowrap !important; white-space: nowrap !important; }
.staff-action-box form { display: inline-flex; margin: 0; }
.staff-action-box .btn, .staff-action-box button { white-space: nowrap !important; flex-shrink: 0; }
</style>
@extends('layouts.admin')
@section('pretitle', 'Administration')
@section('title', 'Staff users & permissions')
@section('actions')
    <div class="staff-action-block"><div class="staff-action-box"><a href="{{ route('staff.create') }}" class="btn btn-primary text-nowrap text-nowrap"><x-icon name="plus" /> Add staff</a>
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
        <table class="table card-table table-vcenter staff-panel-table staff-clean-table">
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
                            <a href="{{ route('staff.edit', $s) }}" class="btn btn-sm btn-outline-secondary text-nowrap text-nowrap">Edit</a>
                            <form method="POST" action="{{ route('staff.toggle', $s) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $s->is_active ? 'btn-outline-warning' : 'btn-outline-success' }} text-nowrap text-nowrap">
                                    {{ $s->is_active ? 'Disable' : 'Enable' }}
                                </button>
                            </form></div></div>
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

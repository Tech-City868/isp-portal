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
    .staff-box-scroll {
        width: 100%;
        overflow-x: auto;
    }
    .staff-box-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        margin: 0;
    }
    .staff-box-table > thead > tr > th {
        background-color: #1e3a5f !important;
        color: #ffffff !important;
        font-weight: 600;
        font-size: 0.85rem;
        padding: 11px 14px !important;
        border: 1px solid #2b4c76 !important;
        vertical-align: middle !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .staff-box-table > tbody > tr > td {
        padding: 11px 14px !important;
        border: 1px solid #cbd5e1 !important;
        vertical-align: middle !important;
        background-color: #ffffff;
        overflow: hidden;
    }
    .staff-col-name { width: 14%; }
    .staff-col-contact { width: 22%; }
    .staff-col-perms { width: 36%; }
    .staff-col-status { width: 12%; }
    .staff-col-action { width: 16%; }

    .staff-cell-clip {
        display: block;
        width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .staff-perm-box {
        width: 100%;
        min-width: 0;
    }
    .staff-perm-top-text {
        display: block;
        width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 0.875rem;
        line-height: 1.45;
        color: #1e293b;
        text-align: center;
    }
    .staff-perm-mini-bar {
        display: flex;
        justify-content: center;
        margin-top: 6px;
    }
    .staff-mini-toggle {
        border: 1px solid #94a3b8;
        background-color: #f8fafc;
        color: #1e3a5f;
        font-size: 0.7rem;
        font-weight: 600;
        line-height: 1.2;
        padding: 2px 8px;
        border-radius: 4px;
        cursor: pointer;
        white-space: nowrap;
    }
    .staff-mini-toggle:hover {
        background-color: #e2e8f0;
    }
    .staff-perm-full-panel {
        display: none;
        flex-wrap: wrap;
        justify-content: center;
        gap: 5px;
        margin-top: 8px;
        padding-top: 8px;
        border-top: 1px dashed #cbd5e1;
    }
    .staff-perm-box.is-expanded .staff-perm-full-panel {
        display: flex;
    }
    .staff-perm-box.is-expanded .staff-perm-top-text {
        white-space: normal;
        word-break: break-word;
    }
    .staff-action-box {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        flex-wrap: nowrap;
        white-space: nowrap;
        max-width: 100%;
    }
    .staff-action-box form {
        margin: 0;
        display: inline-flex;
    }
    .staff-action-box .btn,
    .staff-action-box button {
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
    <div class="staff-box-scroll">
        <table class="staff-box-table">
            <thead>
                <tr>
                    <th class="staff-col-name">Name</th>
                    <th class="staff-col-contact">Email / Phone</th>
                    <th class="staff-col-perms text-center">Permissions</th>
                    <th class="staff-col-status text-center">Status</th>
                    <th class="staff-col-action text-center">Action</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($staff as $s)
                @php
                    $perms = $s->permissions ?? [];
                    $labels = collect($perms)->map(fn ($k) => $modules[$k]['label'] ?? $k)->values();
                    $joinedPermText = $labels->implode(', ');
                @endphp
                <tr>
                    <td class="fw-bold text-center">
                        <span class="staff-cell-clip" title="{{ $s->name }}">{{ $s->name }}</span>
                    </td>
                    <td class="text-center">
                        <div class="staff-cell-clip" title="{{ $s->email }}">{{ $s->email }}</div>
                        @if ($s->phone)
                            <div class="text-secondary small staff-cell-clip" title="{{ $s->phone }}">{{ $s->phone }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="staff-perm-box" id="perm-box-{{ $s->id }}">
                            @if ($labels->isNotEmpty())
                                <div class="staff-perm-top-text" title="{{ $joinedPermText }}">
                                    {{ $joinedPermText }}
                                </div>
                                <div class="staff-perm-mini-bar">
                                    <button
                                        type="button"
                                        class="staff-mini-toggle"
                                        data-more="More ({{ $labels->count() }})"
                                        data-less="Less"
                                        onclick="toggleStaffPermBox('perm-box-{{ $s->id }}', this)"
                                    >More ({{ $labels->count() }})</button>
                                </div>
                                <div class="staff-perm-full-panel">
                                    @foreach ($labels as $lbl)
                                        <span class="badge bg-azure-lt text-nowrap">{{ $lbl }}</span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-secondary small staff-cell-clip text-center">Dashboard only</span>
                            @endif
                        </div>
                    </td>
                    <td class="text-center">
                        <span class="badge {{ $s->is_active ? 'bg-green-lt' : 'bg-red-lt' }} text-nowrap">
                            {{ $s->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="text-center">
                        <div class="staff-action-box">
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

@push('scripts')
<script>
function toggleStaffPermBox(boxId, btn) {
    const box = document.getElementById(boxId);
    if (!box) return;
    const expanded = box.classList.toggle('is-expanded');
    btn.textContent = expanded ? btn.getAttribute('data-less') : btn.getAttribute('data-more');
}
</script>
@endpush

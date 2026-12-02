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
    .staff-table-shell {
        width: 100%;
        overflow-x: auto;
    }
    .staff-grid-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
    }
    .staff-grid-table thead th {
        background-color: #1e3a5f;
        color: #ffffff;
        font-weight: 600;
        font-size: 0.85rem;
        padding: 11px 14px;
        border: 1px solid #2b4c76;
        vertical-align: middle;
        white-space: nowrap;
    }
    .staff-grid-table tbody td {
        padding: 12px 14px;
        border: 1px solid rgba(98, 105, 118, 0.22);
        vertical-align: middle;
        background-color: #ffffff;
    }
    .staff-perm-col {
        min-width: 240px;
        max-width: 420px;
    }
    .staff-perm-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        cursor: pointer;
    }
    .staff-perm-compact-text {
        display: block;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        max-width: 320px;
        font-size: 0.875rem;
        color: #1e293b;
    }
    .staff-perm-full-list {
        display: none;
        flex-wrap: wrap;
        gap: 5px;
        margin-top: 8px;
    }
    .staff-perm-box.is-open .staff-perm-full-list {
        display: flex;
    }
    .staff-perm-box.is-open .staff-perm-compact-text {
        font-weight: 600;
    }
    .staff-perm-toggle-btn {
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #1e3a5f;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 4px;
        white-space: nowrap;
        cursor: pointer;
        flex-shrink: 0;
    }
    .staff-perm-toggle-btn:hover {
        background: #e2e8f0;
    }
    .staff-action-cell-box {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        flex-wrap: nowrap;
        white-space: nowrap;
    }
    .staff-action-cell-box form {
        margin: 0;
        display: inline-flex;
    }
    .staff-action-cell-box .btn,
    .staff-action-cell-box button {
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
    <div class="staff-table-shell">
        <table class="staff-grid-table">
            <thead>
                <tr>
                    <th class="text-nowrap">Name</th>
                    <th class="text-nowrap">Email / Phone</th>
                    <th class="text-nowrap">Permissions</th>
                    <th class="text-center text-nowrap">Status</th>
                    <th class="text-center text-nowrap">Action</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($staff as $s)
                @php
                    $perms = $s->permissions ?? [];
                    $labels = collect($perms)->map(fn ($k) => $modules[$k]['label'] ?? $k)->values();
                    $joinedText = $labels->implode(', ');
                @endphp
                <tr>
                    <td class="fw-bold text-nowrap">{{ $s->name }}</td>
                    <td class="text-nowrap">
                        <div>{{ $s->email }}</div>
                        @if ($s->phone)
                            <div class="text-secondary small">{{ $s->phone }}</div>
                        @endif
                    </td>
                    <td class="staff-perm-col">
                        <div class="staff-perm-box" id="staff-perm-{{ $s->id }}">
                            @if ($labels->isNotEmpty())
                                <div class="staff-perm-summary" onclick="toggleStaffPermBox('staff-perm-{{ $s->id }}', this)">
                                    <span class="staff-perm-compact-text" title="{{ $joinedText }}">
                                        {{ $joinedText }}
                                    </span>
                                    <button
                                        type="button"
                                        class="staff-perm-toggle-btn"
                                        data-more="Show all ({{ $labels->count() }})"
                                        data-less="Hide"
                                    >Show all ({{ $labels->count() }})</button>
                                </div>
                                <div class="staff-perm-full-list">
                                    @foreach ($labels as $lbl)
                                        <span class="badge bg-azure-lt text-nowrap">{{ $lbl }}</span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-secondary small text-nowrap">Dashboard only</span>
                            @endif
                        </div>
                    </td>
                    <td class="text-center text-nowrap">
                        <span class="badge {{ $s->is_active ? 'bg-green-lt' : 'bg-red-lt' }}">
                            {{ $s->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="text-center text-nowrap">
                        <div class="staff-action-cell-box">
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
function toggleStaffPermBox(boxId, triggerEl) {
    const box = document.getElementById(boxId);
    if (!box) return;
    const isOpen = box.classList.toggle('is-open');
    const btn = triggerEl.querySelector('.staff-perm-toggle-btn');
    if (btn) {
        btn.textContent = isOpen ? btn.getAttribute('data-less') : btn.getAttribute('data-more');
    }
}
</script>
@endpush

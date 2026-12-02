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
    .staff-compact-scroll {
        width: 100%;
        overflow-x: auto;
    }
    .staff-compact-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        margin: 0;
    }
    .staff-compact-table > thead > tr > th {
        background-color: #1e3a5f !important;
        color: #ffffff !important;
        font-weight: 600;
        font-size: 0.82rem;
        padding: 8px 10px !important;
        border: 1px solid #2b4c76 !important;
        vertical-align: middle !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .staff-compact-table > tbody > tr > td {
        padding: 8px 10px !important;
        border: 1px solid #cbd5e1 !important;
        vertical-align: middle !important;
        background-color: #ffffff;
        position: relative;
    }
    .staff-col-name { width: 13%; }
    .staff-col-contact { width: 23%; }
    .staff-col-perms { width: 34%; }
    .staff-col-status { width: 11%; }
    .staff-col-action { width: 19%; }

    .staff-clip-text {
        display: block;
        width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 0.84rem;
        line-height: 1.35;
    }
    .staff-perm-trigger-wrap {
        position: relative;
        width: 100%;
        min-width: 0;
    }
    .staff-perm-clickable {
        display: block;
        width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 0.84rem;
        line-height: 1.4;
        color: #1e293b;
        cursor: pointer;
        user-select: none;
        padding: 2px 4px;
        border-radius: 4px;
    }
    .staff-perm-clickable:hover {
        background-color: #f1f5f9;
        color: #0f172a;
    }
    .staff-perm-popover {
        display: none;
        position: fixed;
        z-index: 1080;
        width: 340px;
        max-width: calc(100vw - 24px);
        background-color: #ffffff;
        border: 1px solid #94a3b8;
        border-radius: 8px;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.18);
        padding: 10px 12px;
    }
    .staff-perm-popover.is-visible {
        display: block;
    }
    .staff-perm-popover-title {
        font-size: 0.75rem;
        font-weight: 700;
        color: #475569;
        margin-bottom: 6px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .staff-perm-popover-list {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
    }
    .staff-action-inline {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        flex-wrap: nowrap;
        white-space: nowrap;
    }
    .staff-action-inline form {
        margin: 0;
        display: inline-flex;
    }
    .staff-action-inline .btn,
    .staff-action-inline button {
        white-space: nowrap;
        flex-shrink: 0;
    }
</style>
@endpush

@section('content')
<div class="card mb-3">
    <div class="card-header py-2">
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
    <div class="staff-compact-scroll">
        <table class="staff-compact-table">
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
                    $joinedText = $labels->implode(', ');
                @endphp
                <tr>
                    <td class="fw-bold text-center">
                        <span class="staff-clip-text" title="{{ $s->name }}">{{ $s->name }}</span>
                    </td>
                    <td class="text-center">
                        <div class="staff-clip-text" title="{{ $s->email }}">{{ $s->email }}</div>
                        @if ($s->phone)
                            <div class="text-secondary small staff-clip-text" title="{{ $s->phone }}">{{ $s->phone }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="staff-perm-trigger-wrap">
                            @if ($labels->isNotEmpty())
                                <div
                                    class="staff-perm-clickable text-center"
                                    onclick="toggleStaffPermPopover(event, 'perm-pop-{{ $s->id }}')"
                                >{{ $joinedText }}</div>
                                <div class="staff-perm-popover" id="perm-pop-{{ $s->id }}" onclick="event.stopPropagation()">
                                    <div class="staff-perm-popover-title">
                                        <span>Permissions ({{ $labels->count() }})</span>
                                        <span class="text-secondary" style="cursor:pointer;" onclick="closeAllStaffPermPopovers()">✕</span>
                                    </div>
                                    <div class="staff-perm-popover-list">
                                        @foreach ($labels as $lbl)
                                            <span class="badge bg-azure-lt text-nowrap">{{ $lbl }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <span class="text-secondary small staff-clip-text text-center">Dashboard only</span>
                            @endif
                        </div>
                    </td>
                    <td class="text-center">
                        <span class="badge {{ $s->is_active ? 'bg-green-lt' : 'bg-red-lt' }} text-nowrap">
                            {{ $s->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="text-center">
                        <div class="staff-action-inline">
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
    <div class="card-footer py-2">
        {{ $staff->links() }}
    </div>
</div>
@endsection

@push('scripts')
<script>
function closeAllStaffPermPopovers() {
    document.querySelectorAll('.staff-perm-popover.is-visible').forEach(el => {
        el.classList.remove('is-visible');
    });
}

function toggleStaffPermPopover(event, popId) {
    event.stopPropagation();
    const pop = document.getElementById(popId);
    if (!pop) return;

    const alreadyOpen = pop.classList.contains('is-visible');
    closeAllStaffPermPopovers();
    if (alreadyOpen) return;

    const rect = event.currentTarget.getBoundingClientRect();
    pop.classList.add('is-visible');

    const popWidth = pop.offsetWidth || 340;
    let left = rect.left + (rect.width / 2) - (popWidth / 2);
    left = Math.max(12, Math.min(left, window.innerWidth - popWidth - 12));

    let top = rect.bottom + 8;
    const popHeight = pop.offsetHeight || 160;
    if (top + popHeight > window.innerHeight - 12) {
        top = Math.max(12, rect.top - popHeight - 8);
    }

    pop.style.left = left + 'px';
    pop.style.top = top + 'px';
}

document.addEventListener('click', closeAllStaffPermPopovers);
window.addEventListener('scroll', closeAllStaffPermPopovers, true);
</script>
@endpush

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
    .staff-grid-wrap {
        width: 100%;
        overflow-x: auto;
    }
    .staff-col-table {
        width: 100%;
        border-collapse: collapse;
    }
    .staff-col-table th,
    .staff-col-table td {
        vertical-align: middle !important;
        padding: 12px 14px !important;
        border-right: 1px solid rgba(98, 105, 118, 0.16);
    }
    .staff-col-table th:last-child,
    .staff-col-table td:last-child {
        border-right: 0;
    }
    .staff-perm-cell {
        min-width: 280px;
        max-width: 460px;
    }
    .staff-perm-wrap {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }
    .staff-perm-wrap .badge {
        white-space: nowrap;
        margin: 0 !important;
    }
    .staff-perm-extra {
        display: none;
    }
    .staff-perm-wrap.is-expanded .staff-perm-extra {
        display: inline-flex;
    }
    .staff-perm-toggle {
        border: 1px dashed rgba(32, 107, 196, 0.55);
        background: rgba(32, 107, 196, 0.06);
        color: #206bc4;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 999px;
        cursor: pointer;
        white-space: nowrap;
        line-height: 1.35;
    }
    .staff-perm-toggle:hover {
        background: rgba(32, 107, 196, 0.14);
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
    <div class="staff-grid-wrap">
        <table class="table card-table table-vcenter staff-col-table">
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
                    $visibleLimit = 3;
                    $extraCount = max(0, $labels->count() - $visibleLimit);
                @endphp
                <tr>
                    <td class="fw-bold text-nowrap">{{ $s->name }}</td>
                    <td class="text-nowrap">
                        <div>{{ $s->email }}</div>
                        @if ($s->phone)
                            <div class="text-secondary small">{{ $s->phone }}</div>
                        @endif
                    </td>
                    <td class="staff-perm-cell">
                        <div class="staff-perm-wrap" id="perm-wrap-{{ $s->id }}">
                            @forelse ($labels as $idx => $lbl)
                                <span class="badge bg-azure-lt {{ $idx >= $visibleLimit ? 'staff-perm-extra' : '' }}">
                                    {{ $lbl }}
                                </span>
                            @empty
                                <span class="text-secondary small text-nowrap">Dashboard only</span>
                            @endforelse

                            @if ($extraCount > 0)
                                <button
                                    type="button"
                                    class="staff-perm-toggle"
                                    data-target="perm-wrap-{{ $s->id }}"
                                    data-more-text="+{{ $extraCount }} more"
                                    data-less-text="Show less"
                                    onclick="toggleStaffPermissions(this)"
                                >+{{ $extraCount }} more</button>
                            @endif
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

@push('scripts')
<script>
function toggleStaffPermissions(btn) {
    const targetId = btn.getAttribute('data-target');
    const wrap = document.getElementById(targetId);
    if (!wrap) return;
    const expanded = wrap.classList.toggle('is-expanded');
    btn.textContent = expanded
        ? btn.getAttribute('data-less-text')
        : btn.getAttribute('data-more-text');
}
</script>
@endpush

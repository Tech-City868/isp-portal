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
    .staff-grid-box {
        width: 100%;
        overflow-x: auto;
    }
    table.staff-strict-grid {
        width: 100% !important;
        border-collapse: collapse !important;
        table-layout: fixed !important;
        margin: 0 !important;
    }
    table.staff-strict-grid > thead > tr > th {
        background-color: #1e3a5f !important;
        color: #ffffff !important;
        font-weight: 600 !important;
        font-size: 0.82rem !important;
        padding: 9px 10px !important;
        border: 1px solid #2b4c76 !important;
        vertical-align: middle !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }
    table.staff-strict-grid > tbody > tr > td {
        padding: 8px 10px !important;
        border: 1px solid #cbd5e1 !important;
        vertical-align: middle !important;
        background-color: #ffffff !important;
        overflow: hidden !important;
    }
    .staff-perm-single-line {
        display: block !important;
        width: 100% !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
        font-size: 0.84rem !important;
        line-height: 1.4 !important;
        color: #1e293b !important;
        cursor: pointer !important;
        text-align: center !important;
    }
    .staff-perm-single-line:hover {
        text-decoration: underline;
    }
    .staff-perm-drawer {
        display: none !important;
        flex-wrap: wrap !important;
        justify-content: center !important;
        gap: 5px !important;
        margin-top: 8px !important;
        padding-top: 8px !important;
        border-top: 1px dashed #cbd5e1 !important;
    }
    .staff-perm-drawer.is-open {
        display: flex !important;
    }
    .staff-action-row {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
        flex-wrap: nowrap !important;
        white-space: nowrap !important;
    }
    .staff-action-row form {
        display: inline-flex !important;
        margin: 0 !important;
    }
    .staff-action-row .btn,
    .staff-action-row button {
        white-space: nowrap !important;
        flex-shrink: 0 !important;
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
    <div class="staff-grid-box">
        <table class="staff-strict-grid">
            <thead>
                <tr>
                    <th style="width: 13%; border: 1px solid #2b4c76;">Name</th>
                    <th style="width: 23%; border: 1px solid #2b4c76;">Email / Phone</th>
                    <th style="width: 34%; border: 1px solid #2b4c76; text-align: center;">Permissions</th>
                    <th style="width: 11%; border: 1px solid #2b4c76; text-align: center;">Status</th>
                    <th style="width: 19%; border: 1px solid #2b4c76; text-align: center;">Action</th>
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
                    <td style="border: 1px solid #cbd5e1; text-align: center;" class="fw-bold">
                        <div style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $s->name }}">
                            {{ $s->name }}
                        </div>
                    </td>
                    <td style="border: 1px solid #cbd5e1; text-align: center;">
                        <div style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $s->email }}">
                            {{ $s->email }}
                        </div>
                        @if ($s->phone)
                            <div class="text-secondary small" style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $s->phone }}">
                                {{ $s->phone }}
                            </div>
                        @endif
                    </td>
                    <td style="border: 1px solid #cbd5e1;">
                        @if ($labels->isNotEmpty())
                            <div
                                class="staff-perm-single-line"
                                title="Click to toggle all permissions"
                                onclick="togglePermDrawer('perm-drawer-{{ $s->id }}')"
                            >{{ $joinedText }}</div>
                            <div class="staff-perm-drawer" id="perm-drawer-{{ $s->id }}">
                                @foreach ($labels as $lbl)
                                    <span class="badge bg-azure-lt text-nowrap">{{ $lbl }}</span>
                                @endforeach
                            </div>
                        @else
                            <div class="text-secondary small" style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; text-align: center;">
                                Dashboard only
                            </div>
                        @endif
                    </td>
                    <td style="border: 1px solid #cbd5e1; text-align: center;">
                        <span class="badge {{ $s->is_active ? 'bg-green-lt' : 'bg-red-lt' }} text-nowrap">
                            {{ $s->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td style="border: 1px solid #cbd5e1; text-align: center;">
                        <div class="staff-action-row">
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
                    <td colspan="5" style="border: 1px solid #cbd5e1; text-align: center;" class="text-secondary py-4">
                        Ekhono kono staff user add kora hoyni.
                    </td>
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
function togglePermDrawer(drawerId) {
    const drawer = document.getElementById(drawerId);
    if (!drawer) return;
    drawer.classList.toggle('is-open');
}
</script>
@endpush

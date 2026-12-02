@extends('layouts.admin')
@section('pretitle', 'Staff users')
@section('title', $member->exists ? 'Edit staff & permissions' : 'New staff user')
@section('content')
@php
    $selectedPerms = old('permissions', $member->permissions ?? ['dashboard']);
@endphp
<form method="POST" action="{{ $member->exists ? route('staff.update', $member) : route('staff.store') }}" class="card">
    @csrf
    @if ($member->exists) @method('PUT') @endif
    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label">Staff Name</label>
                <input type="text" name="name" value="{{ old('name', $member->name) }}" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Email (Login ID)</label>
                <input type="email" name="email" value="{{ old('email', $member->email) }}" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Phone (optional)</label>
                <input type="text" name="phone" value="{{ old('phone', $member->phone) }}" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label">Password {{ $member->exists ? '(blank rakhle ager ta thakbe)' : '' }}</label>
                <input type="password" name="password" class="form-control" {{ $member->exists ? '' : 'required' }}>
            </div>
            <div class="col-12">
                <label class="form-check">
                    <input type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $member->is_active ?? true))>
                    <span class="form-check-label">Active account (login korte parbe)</span>
                </label>
            </div>
        </div>

        <hr>
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h3 class="card-title mb-0">Select Permissions (je gulo tick diben shudhu seguloi access pabe)</h3>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary" id="perm-all">Select All</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="perm-none">Clear All</button>
            </div>
        </div>
        <div class="row g-2">
            @foreach ($modules as $key => $mod)
                <div class="col-sm-6 col-md-4 col-lg-3">
                    <label class="form-check border rounded p-2 h-100">
                        <input type="checkbox" name="permissions[]" value="{{ $key }}" class="form-check-input perm-box" @checked(in_array($key, $selectedPerms, true))>
                        <span class="form-check-label fw-medium">{{ $mod['label'] }}</span>
                    </label>
                </div>
            @endforeach
        </div>
    </div>
    <div class="card-footer text-end">
        <a href="{{ route('staff.index') }}" class="btn btn-link">Cancel</a>
        <button type="submit" class="btn btn-primary">Save Staff</button>
    </div>
</form>
<script>
document.getElementById('perm-all')?.addEventListener('click', function () {
    document.querySelectorAll('.perm-box').forEach(function (el) { el.checked = true; });
});
document.getElementById('perm-none')?.addEventListener('click', function () {
    document.querySelectorAll('.perm-box').forEach(function (el) { el.checked = el.value === 'dashboard'; });
});
</script>
@endsection

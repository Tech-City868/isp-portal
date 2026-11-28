@extends('layouts.admin')
@section('title', $package->exists ? 'Edit package' : 'New package')
@section('content')
<div class="row"><div class="col-lg-6">
    <form method="POST" action="{{ $package->exists ? route('packages.update', $package) : route('packages.store') }}" class="card">
        @csrf
        @if ($package->exists) @method('PUT') @endif
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            <div class="mb-3"><label class="form-label">Package name</label>
                <input name="name" value="{{ old('name', $package->name) }}" class="form-control" placeholder="10 Mbps Home" required></div>
            <div class="row g-3 mb-3">
                <div class="col-6"><label class="form-label">Download (Mbps)</label>
                    <input type="number" name="download_mbps" value="{{ old('download_mbps', $package->download_mbps) }}" class="form-control" required></div>
                <div class="col-6"><label class="form-label">Upload (Mbps)</label>
                    <input type="number" name="upload_mbps" value="{{ old('upload_mbps', $package->upload_mbps) }}" class="form-control" required></div>
            </div>
            <div class="mb-3"><label class="form-label">Monthly price (৳)</label>
                <input type="number" step="0.01" name="price" value="{{ old('price', $package->price) }}" class="form-control" required></div>
            <label class="form-check">
                <input type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $package->is_active))>
                <span class="form-check-label">Active</span>
            </label>
        </div>
        <div class="card-footer text-end">
            <a href="{{ route('packages.index') }}" class="btn btn-link">Cancel</a>
            <button class="btn btn-primary">Save</button>
        </div>
    </form>
</div></div>
@endsection

@extends('layouts.admin')
@section('title', $package->exists ? 'Edit package' : 'New package')
@section('content')
<form method="POST" action="{{ $package->exists ? route('packages.update', $package) : route('packages.store') }}"
      class="max-w-lg bg-white rounded-xl border border-slate-200 p-5 space-y-4">
    @csrf
    @if ($package->exists) @method('PUT') @endif
    @if ($errors->any())
        <div class="text-sm text-red-600 bg-red-50 rounded-lg px-3 py-2">{{ $errors->first() }}</div>
    @endif
    <div>
        <label class="block text-sm mb-1">Package name</label>
        <input name="name" value="{{ old('name', $package->name) }}" required placeholder="10 Mbps Home"
               class="w-full rounded-lg border border-slate-300 px-3 py-2">
    </div>
    <div class="grid grid-cols-2 gap-3">
        <div>
            <label class="block text-sm mb-1">Download (Mbps)</label>
            <input type="number" name="download_mbps" value="{{ old('download_mbps', $package->download_mbps) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block text-sm mb-1">Upload (Mbps)</label>
            <input type="number" name="upload_mbps" value="{{ old('upload_mbps', $package->upload_mbps) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
    </div>
    <div>
        <label class="block text-sm mb-1">Monthly price (৳)</label>
        <input type="number" step="0.01" name="price" value="{{ old('price', $package->price) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
    </div>
    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $package->is_active))> Active
    </label>
    <div class="flex gap-2">
        <button class="px-4 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">Save</button>
        <a href="{{ route('packages.index') }}" class="px-4 py-2 rounded-lg border border-slate-300">Cancel</a>
    </div>
</form>
@endsection

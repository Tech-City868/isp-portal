@extends('layouts.admin')
@section('title', 'Packages')
@section('content')
<div class="flex justify-between items-center mb-4">
    <h1 class="text-lg font-semibold">Packages</h1>
    <a href="{{ route('packages.create') }}" class="px-3 py-2 rounded-lg bg-indigo-600 text-white text-sm hover:bg-indigo-700">+ New package</a>
</div>
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-slate-500 text-left">
            <tr><th class="px-4 py-2">Name</th><th class="px-4 py-2">Speed (Down/Up)</th><th class="px-4 py-2">Price</th><th class="px-4 py-2">Customers</th><th class="px-4 py-2">Status</th><th class="px-4 py-2"></th></tr>
        </thead>
        <tbody>
        @forelse ($packages as $p)
            <tr class="border-t border-slate-100">
                <td class="px-4 py-2 font-medium">{{ $p->name }}</td>
                <td class="px-4 py-2">{{ $p->download_mbps }}M / {{ $p->upload_mbps }}M</td>
                <td class="px-4 py-2">৳ {{ number_format($p->price) }}</td>
                <td class="px-4 py-2">{{ $p->customers_count }}</td>
                <td class="px-4 py-2">
                    <span class="px-2 py-0.5 rounded-lg text-xs {{ $p->is_active ? 'bg-green-50 text-green-700' : 'bg-slate-100 text-slate-500' }}">{{ $p->is_active ? 'Active' : 'Inactive' }}</span>
                </td>
                <td class="px-4 py-2 text-right"><a href="{{ route('packages.edit', $p) }}" class="text-indigo-600">Edit</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-6 text-slate-500">Ekhono kono package nai. "+ New package" chapo.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection

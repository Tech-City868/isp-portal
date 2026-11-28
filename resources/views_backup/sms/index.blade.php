@extends('layouts.admin')
@section('title', 'SMS Log')
@section('content')
<div class="mb-3 text-sm text-slate-500">Driver: <b>{{ config('sms.driver') }}</b> @if(config('sms.driver') !== 'http') (log mode: asol SMS jay na) @endif</div>
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-slate-500 text-left">
            <tr><th class="px-4 py-2">Time</th><th class="px-4 py-2">Phone</th><th class="px-4 py-2">Type</th><th class="px-4 py-2">Message</th><th class="px-4 py-2">Status</th></tr>
        </thead>
        <tbody>
        @forelse ($logs as $l)
            <tr class="border-t border-slate-100 align-top">
                <td class="px-4 py-2 whitespace-nowrap">{{ $l->created_at->format('d M, h:i A') }}</td>
                <td class="px-4 py-2">{{ $l->phone }}</td>
                <td class="px-4 py-2">{{ $l->type }}</td>
                <td class="px-4 py-2 max-w-md">{{ $l->message }}</td>
                <td class="px-4 py-2">
                    @php $c = ['sent' => 'bg-green-50 text-green-700', 'logged' => 'bg-slate-100 text-slate-600', 'failed' => 'bg-red-50 text-red-700'][$l->status] ?? 'bg-amber-50 text-amber-700'; @endphp
                    <span class="px-2 py-0.5 rounded-lg text-xs {{ $c }}" title="{{ $l->response }}">{{ $l->status }}</span>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-6 text-slate-500">Ekhono kono SMS nai.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection

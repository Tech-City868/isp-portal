@extends('layouts.admin')
@section('title', 'SMS Log')
@section('content')
<div class="alert alert-info">
    SMS driver: <b>{{ config('sms.driver') }}</b>
    @if (config('sms.driver') !== 'http') (log mode: asol SMS jay na) @endif
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Time</th><th>Phone</th><th>Type</th><th>Message</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($logs as $l)
                <tr>
                    <td>{{ $l->created_at->format('d M, h:i A') }}</td>
                    <td>{{ $l->phone }}</td>
                    <td>{{ $l->type }}</td>
                    <td class="wrap" style="max-width:420px">{{ $l->message }}</td>
                    <td>
                        @php $b = ['sent' => 'bg-green-lt', 'logged' => 'bg-secondary-lt', 'failed' => 'bg-red-lt'][$l->status] ?? 'bg-yellow-lt'; @endphp
                        <span class="badge {{ $b }}" title="{{ $l->response }}">{{ $l->status }}</span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-4">Ekhono kono SMS nai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $logs->links() }}</div>
</div>
@endsection

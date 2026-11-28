@extends('layouts.admin')
@section('pretitle', 'Accounting')
@section('title', 'Journal')
@section('actions')
    <a href="{{ route('accounts.journal.create') }}" class="btn btn-primary"><x-icon name="plus" /> New journal entry</a>
@endsection
@section('content')
<div class="card mb-3"><div class="card-body">
    <form method="GET" class="d-flex gap-2 align-items-end">
        <div><label class="form-label">From</label><input type="date" name="from" value="{{ $from }}" class="form-control"></div>
        <div><label class="form-label">To</label><input type="date" name="to" value="{{ $to }}" class="form-control"></div>
        <button class="btn btn-outline-secondary">Show</button>
    </form>
</div></div>
@forelse ($entries as $e)
    <div class="card mb-3">
        <div class="card-header">
            <h3 class="card-title">{{ \Illuminate\Support\Carbon::parse($e->entry_date)->format('d M Y') }} · {{ $e->narration }} @if ($e->reference)<span class="text-secondary">({{ $e->reference }})</span>@endif</h3>
            <div class="card-actions"><form method="POST" action="{{ route('accounts.journal.destroy', $e->id) }}" onsubmit="return confirm('Journal delete korbe?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></div>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter table-compact">
                <thead><tr><th>Account</th><th class="text-end">Debit</th><th class="text-end">Credit</th></tr></thead>
                <tbody>
                @foreach ($lines[$e->id] ?? [] as $l)
                    <tr><td>{{ $l->account_code }} · {{ $map[$l->account_code][0] ?? '?' }}</td>
                        <td class="text-end">{{ $l->debit > 0 ? number_format($l->debit, 2) : '' }}</td><td class="text-end">{{ $l->credit > 0 ? number_format($l->credit, 2) : '' }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer text-secondary small">By {{ $e->created_by }}</div>
    </div>
@empty
    <div class="card"><div class="card-body text-center text-secondary py-4">Ei range e kono journal entry nai.</div></div>
@endforelse
@endsection

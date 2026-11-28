@extends('layouts.admin')
@section('pretitle', 'Accounting')
@section('title', $cfg['label'] . ' history')
@section('actions')
    <a href="{{ route('accounts.history', array_merge(['kind' => $kind], request()->query(), ['export' => 'csv'])) }}" class="btn btn-navy"><x-icon name="file" /> Excel (CSV)</a>
    <a href="{{ route('accounts.entries', $kind) }}" class="btn btn-primary"><x-icon name="plus" /> Add {{ strtolower($cfg['label']) }}</a>
@endsection
@section('content')
@php $dc = $cfg['date']; @endphp
<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="row g-2">
            <div class="col-md-2"><input type="date" name="from" value="{{ $from }}" class="form-control" title="From"></div>
            <div class="col-md-2"><input type="date" name="to" value="{{ $to }}" class="form-control" title="To"></div>
            <div class="col-md-2"><select name="category" class="form-select"><option value="">All category</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected((string) request('category') === (string) $c->id)>{{ $c->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="method" class="form-select"><option value="">All method</option>
                @foreach (\App\Services\Accounting::METHODS as $m)<option value="{{ $m }}" @selected(request('method') === $m)>{{ ucfirst($m) }}</option>@endforeach</select></div>
            @if ($kind === 'income')
                <div class="col-md-2"><select name="type" class="form-select"><option value="">All type</option>
                    @foreach (['service', 'product', 'other'] as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ ucfirst($t) }}</option>@endforeach</select></div>
            @endif
            <div class="col-md-2"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Note / reference"></div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-compact">
            <thead><tr><th>Date</th><th>Category</th>@if ($kind === 'income')<th>Type</th>@else<th>Paid to</th>@endif<th>Method</th><th>Reference</th><th>Note</th><th>By</th><th class="text-end">Amount</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td>{{ $r->$dc->format('d M Y') }}</td>
                    <td>{{ $r->category->name ?? '-' }}</td>
                    <td>{{ $kind === 'income' ? ucfirst($r->type) : ($r->paid_to ?: '-') }}</td>
                    <td>{{ ucfirst($r->method) }}</td>
                    <td>{{ $r->reference ?: '-' }}</td>
                    <td class="wrap">{{ $r->note ?: '-' }}</td>
                    <td>{{ $r->created_by }}</td>
                    <td class="text-end fw-bold">{{ number_format($r->amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-4">Kono entry nai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center">
        <b>Total: ৳ {{ number_format($total, 2) }}</b>
        {{ $rows->links() }}
    </div>
</div>
@endsection

@extends('layouts.admin')
@section('pretitle', 'Accounting')
@section('title', 'Chart of accounts')
@section('content')
@php $tb = ['asset' => 'bg-blue-lt', 'liability' => 'bg-orange-lt', 'equity' => 'bg-purple-lt', 'revenue' => 'bg-green-lt', 'expense' => 'bg-red-lt']; @endphp
<div class="row row-cards">
    <div class="col-lg-4">
        <form method="POST" action="{{ route('accounts.chart.store') }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">Add custom account</h3></div>
            <div class="card-body">
                @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
                <div class="mb-3"><label class="form-label">Code (4 digit)</label><input name="code" value="{{ old('code') }}" class="form-control" placeholder="2300" maxlength="4" required></div>
                <div class="mb-3"><label class="form-label">Name</label><input name="name" value="{{ old('name') }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Type</label>
                    <select name="type" class="form-select">@foreach (['asset', 'liability', 'equity', 'revenue', 'expense'] as $t)<option value="{{ $t }}" @selected(old('type') === $t)>{{ ucfirst($t) }}</option>@endforeach</select></div>
                <div class="text-secondary small">Custom account e shudhu <b>Journal</b> diye entry hoy (jemon Accrued expense, Depreciation, Loan). Cash/stock/payable auto account.</div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Add</button></div>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="table-responsive">
                <table class="table card-table table-vcenter table-compact">
                    <thead><tr><th>Code</th><th>Account</th><th>Type</th><th>Source</th><th class="text-end">Balance today (Dr + / Cr −)</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($rows as $r)
                        <tr>
                            <td class="fw-bold">{{ $r->code }}</td><td>{{ $r->name }}</td>
                            <td><span class="badge {{ $tb[$r->type] ?? '' }}">{{ ucfirst($r->type) }}</span></td>
                            <td>{{ $r->custom ? 'Custom' : ($r->derived ? 'Auto (sub-ledger)' : 'System') }}</td>
                            <td class="text-end {{ $r->net < 0 ? 'text-red' : '' }}">{{ $r->net != 0 ? number_format($r->net, 2) : '-' }}</td>
                            <td class="text-end">@if ($r->custom)<form method="POST" action="{{ route('accounts.chart.destroy', $r->custom) }}" onsubmit="return confirm('Delete korbe?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@extends('layouts.admin')
@section('pretitle', 'Bandwidth buy')
@section('title', 'Purchase bill')
@section('content')
@php $methods = \App\Services\Accounting::METHODS; @endphp
<div class="row g-2 mb-3">
    <div class="col-6 col-lg-4"><x-tile size="sm" label="Billed (selected range)" :value="'৳ ' . number_format($tiles['billed'])" color="cyan" icon="file-text" caption="Provider bill" /></div>
    <div class="col-6 col-lg-4"><x-tile size="sm" label="Paid (selected range)" :value="'৳ ' . number_format($tiles['paid'])" color="teal" icon="wallet" caption="Provider ke dewa" /></div>
    <div class="col-12 col-lg-4"><x-tile size="sm" label="Total payable due" :value="'৳ ' . number_format($tiles['due'])" color="purple" icon="alert" caption="Shob provider er baki" /></div>
</div>
<div class="row row-cards">
    <div class="col-lg-4">
        <form method="POST" action="{{ route('bandwidth.bills.store') }}" class="card mb-3">
            @csrf
            <div class="card-header"><h3 class="card-title">Add purchase bill</h3></div>
            <div class="card-body">
                @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
                <div class="mb-2"><label class="form-label">Provider</label>
                    <select name="provider_id" class="form-select" required><option value="">Select</option>
                        @foreach ($providers as $p)<option value="{{ $p->id }}" @selected(old('provider_id') == $p->id)>{{ $p->name }}</option>@endforeach</select>
                    @if ($providers->isEmpty())<div class="form-hint text-danger">Age Bandwidth buy → Provider add koro.</div>@endif</div>
                <div class="mb-2"><label class="form-label">Item</label>
                    <select name="item_id" class="form-select"><option value="">-</option>
                        @foreach ($items as $i)<option value="{{ $i->id }}" @selected(old('item_id') == $i->id)>{{ $i->name }}</option>@endforeach</select></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label">Bill date</label><input type="date" name="bill_date" value="{{ old('bill_date', today()->toDateString()) }}" class="form-control" required></div>
                    <div class="col-6"><label class="form-label">Bill no</label><input name="bill_no" value="{{ old('bill_no') }}" class="form-control"></div>
                    <div class="col-4"><label class="form-label">Mbps</label><input type="number" step="0.01" name="qty" value="{{ old('qty') }}" class="form-control"></div>
                    <div class="col-4"><label class="form-label">Rate</label><input type="number" step="0.01" name="rate" value="{{ old('rate') }}" class="form-control"></div>
                    <div class="col-4"><label class="form-label">Amount (৳)</label><input type="number" step="0.01" name="amount" value="{{ old('amount') }}" class="form-control" placeholder="auto"></div>
                </div>
                <div class="mb-2"><label class="form-label">Note</label><input name="note" value="{{ old('note') }}" class="form-control"></div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Add bill</button></div>
        </form>
        <div class="card">
            <div class="card-header"><h3 class="card-title">Due by provider</h3></div>
            <div class="list-group list-group-flush">
                @forelse ($byProvider as $r)
                    <div class="list-group-item d-flex justify-content-between"><span>{{ $r->name }}</span><b class="text-red">৳ {{ number_format($r->due, 2) }}</b></div>
                @empty
                    <div class="list-group-item text-secondary">Kono due nai.</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body border-bottom py-3">
                <form method="GET" class="row g-2">
                    <div class="col-md-3"><input type="date" name="from" value="{{ $from }}" class="form-control"></div>
                    <div class="col-md-3"><input type="date" name="to" value="{{ $to }}" class="form-control"></div>
                    <div class="col-md-3"><select name="provider" class="form-select"><option value="">All provider</option>
                        @foreach ($providers as $p)<option value="{{ $p->id }}" @selected((string) $provider === (string) $p->id)>{{ $p->name }}</option>@endforeach</select></div>
                    <div class="col-md-2"><select name="status" class="form-select"><option value="">All</option>
                        @foreach (['unpaid', 'partial', 'paid'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
                    <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter table-compact">
                    <thead><tr><th>Date</th><th>Bill</th><th>Provider</th><th>Item</th><th class="text-end">Amount</th><th class="text-end">Paid</th><th class="text-end">Due</th><th>Status</th><th>Pay</th></tr></thead>
                    <tbody>
                    @forelse ($bills as $b)
                        @php $due = round($b->amount - $b->paid_amount, 2); $bd = ['paid' => 'bg-green-lt', 'partial' => 'bg-yellow-lt', 'unpaid' => 'bg-red-lt'][$b->status] ?? ''; @endphp
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($b->bill_date)->format('d M Y') }}</td><td>{{ $b->bill_no ?: '-' }}</td>
                            <td class="fw-bold">{{ $b->provider }}</td><td>{{ $b->item ?: '-' }}@if ($b->qty > 0)<div class="text-secondary small">{{ (float) $b->qty }} × {{ (float) $b->rate }}</div>@endif</td>
                            <td class="text-end">{{ number_format($b->amount, 2) }}</td><td class="text-end">{{ number_format($b->paid_amount, 2) }}</td>
                            <td class="text-end {{ $due > 0 ? 'text-red' : '' }}">{{ number_format($due, 2) }}</td>
                            <td><span class="badge {{ $bd }}">{{ ucfirst($b->status) }}</span></td>
                            <td class="text-nowrap">
                                @if ($due > 0)
                                    <form method="POST" action="{{ route('bandwidth.bills.pay', $b->id) }}" class="d-inline-flex gap-1">
                                        @csrf<input type="hidden" name="paid_date" value="{{ today()->toDateString() }}">
                                        <input type="number" step="0.01" name="amount" value="{{ $due }}" class="form-control form-control-sm" style="width:100px">
                                        <select name="method" class="form-select form-select-sm" style="width:85px">@foreach ($methods as $m)<option value="{{ $m }}">{{ ucfirst($m) }}</option>@endforeach</select>
                                        <button class="btn btn-sm btn-success">Pay</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('bandwidth.bills.destroy', $b->id) }}" class="d-inline" onsubmit="return confirm('Delete korbe?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
                                @endif
                                @if ($due > 0 && $b->paid_amount == 0)
                                    <form method="POST" action="{{ route('bandwidth.bills.destroy', $b->id) }}" class="d-inline" onsubmit="return confirm('Delete korbe?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">×</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-secondary py-4">Kono bill nai.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">{{ $bills->links() }}</div>
        </div>
    </div>
</div>
@endsection

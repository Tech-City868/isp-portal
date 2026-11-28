@extends('layouts.admin')
@section('pretitle', 'Bandwidth sale')
@section('title', 'Sale bill')
@section('content')
@php $methods = \App\Services\Accounting::METHODS; @endphp
<div class="row g-2 mb-3">
    <div class="col-6 col-lg-4"><x-tile size="sm" label="Billed (month)" :value="'৳ ' . number_format($tiles['billed'])" color="cyan" icon="file-text" caption="Ei mash er sale bill" /></div>
    <div class="col-6 col-lg-4"><x-tile size="sm" label="Received (month)" :value="'৳ ' . number_format($tiles['received'])" color="teal" icon="wallet" caption="Ei mashe paoa taka" /></div>
    <div class="col-12 col-lg-4"><x-tile size="sm" label="Total receivable due" :value="'৳ ' . number_format($tiles['due'])" color="purple" icon="alert" caption="Shob client er baki" /></div>
</div>
<div class="row row-cards">
    <div class="col-lg-4">
        <form method="POST" action="{{ route('bandwidth.sales.generate') }}" class="card mb-3" onsubmit="return confirm('Shob active bandwidth client er bill toiri korbe?')">
            @csrf
            <div class="card-header"><h3 class="card-title">Monthly bill generate</h3></div>
            <div class="card-body"><label class="form-label">Month</label><input type="month" name="month" value="{{ $month }}" class="form-control">
                <div class="form-hint">Shob active client er (capacity × rate) bill. Age-i thakle skip.</div></div>
            <div class="card-footer text-end"><button class="btn btn-primary">Generate</button></div>
        </form>
        <form method="POST" action="{{ route('bandwidth.sales.store') }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">Add sale bill</h3></div>
            <div class="card-body">
                @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
                <div class="mb-2"><label class="form-label">Client</label>
                    <select name="client_id" class="form-select" required><option value="">Select</option>
                        @foreach ($clients as $c)<option value="{{ $c->id }}" @selected(old('client_id') == $c->id)>{{ $c->name }}</option>@endforeach</select>
                    @if ($clients->isEmpty())<div class="form-hint text-danger">Age Bandwidth sale → Client add koro.</div>@endif</div>
                <div class="row g-2 mb-2">
                    <div class="col-12"><label class="form-label">Month</label><input type="month" name="month" value="{{ old('month', $month) }}" class="form-control" required></div>
                    <div class="col-4"><label class="form-label">Mbps</label><input type="number" step="0.01" name="qty" value="{{ old('qty') }}" class="form-control"></div>
                    <div class="col-4"><label class="form-label">Rate</label><input type="number" step="0.01" name="rate" value="{{ old('rate') }}" class="form-control"></div>
                    <div class="col-4"><label class="form-label">Amount</label><input type="number" step="0.01" name="amount" value="{{ old('amount') }}" class="form-control" placeholder="auto"></div>
                </div>
                <div class="mb-2"><label class="form-label">Note</label><input name="note" value="{{ old('note') }}" class="form-control"></div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Add</button></div>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body border-bottom py-3">
                <form method="GET" class="row g-2">
                    <div class="col-md-3"><input type="month" name="month" value="{{ $month }}" class="form-control"></div>
                    <div class="col-md-4"><select name="client" class="form-select"><option value="">All client</option>
                        @foreach ($clients as $c)<option value="{{ $c->id }}" @selected((string) $client === (string) $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                    <div class="col-md-3"><select name="status" class="form-select"><option value="">All</option>
                        @foreach (['unpaid', 'partial', 'paid'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
                    <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter table-compact">
                    <thead><tr><th>Client</th><th>Mbps × Rate</th><th class="text-end">Amount</th><th class="text-end">Received</th><th class="text-end">Due</th><th>Status</th><th>Receive</th></tr></thead>
                    <tbody>
                    @forelse ($sales as $s)
                        @php $due = round($s->amount - $s->paid_amount, 2); $bd = ['paid' => 'bg-green-lt', 'partial' => 'bg-yellow-lt', 'unpaid' => 'bg-red-lt'][$s->status] ?? ''; @endphp
                        <tr>
                            <td class="fw-bold">{{ $s->client }}</td><td>{{ (float) $s->qty }} × {{ (float) $s->rate }}</td>
                            <td class="text-end">{{ number_format($s->amount, 2) }}</td><td class="text-end">{{ number_format($s->paid_amount, 2) }}</td>
                            <td class="text-end {{ $due > 0 ? 'text-red' : '' }}">{{ number_format($due, 2) }}</td>
                            <td><span class="badge {{ $bd }}">{{ ucfirst($s->status) }}</span></td>
                            <td class="text-nowrap">
                                @if ($due > 0)
                                    <form method="POST" action="{{ route('bandwidth.sales.receive', $s->id) }}" class="d-inline-flex gap-1">
                                        @csrf<input type="hidden" name="received_date" value="{{ today()->toDateString() }}">
                                        <input type="number" step="0.01" name="amount" value="{{ $due }}" class="form-control form-control-sm" style="width:100px">
                                        <select name="method" class="form-select form-select-sm" style="width:85px">@foreach ($methods as $m)<option value="{{ $m }}">{{ ucfirst($m) }}</option>@endforeach</select>
                                        <button class="btn btn-sm btn-success">Receive</button>
                                    </form>
                                @endif
                                @if ($s->paid_amount == 0)
                                    <form method="POST" action="{{ route('bandwidth.sales.destroy', $s->id) }}" class="d-inline" onsubmit="return confirm('Delete korbe?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">×</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-4">Ei mashe kono bill nai. "Generate" chapo.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">{{ $sales->links() }}</div>
        </div>
    </div>
</div>
@endsection

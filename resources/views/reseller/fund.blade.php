@extends('layouts.reseller')
@section('title', 'Add fund')
@section('content')
<div class="row row-cards">
    @if (\App\Services\Gateways::available('bkash', 'reseller'))
    <div class="col-lg-5">
        <form method="POST" action="{{ route('reseller.fund.bkash') }}" class="card h-100">
            @csrf
            <div class="card-header"><h3 class="card-title">Pay with bKash (auto)</h3></div>
            <div class="card-body">
                @if ($bkashMock)
                    <div class="alert alert-warning">TEST MODE: eta nokol bKash, asol taka katbe na, kintu balance e fake fund jug hobe.</div>
                @endif
                @if ($errors->has('amount'))
                    <div class="alert alert-danger" role="alert">{{ $errors->first('amount') }}</div>
                @endif
                <div class="mb-3">
                    <label class="form-label">Amount (৳)</label>
                    <input type="number" step="1" min="50" max="100000" name="amount" value="{{ old('amount') }}" class="form-control" placeholder="Minimum ৳50" required>
                </div>
                <div class="text-secondary small">Payment sofol hole balance e <b>auto jug</b> hobe, ar user block thakle auto chalu hobe.</div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-pink">Pay with bKash</button></div>
        </form>
    </div>
    @endif
    @if (\App\Services\Gateways::available('nagad', 'reseller'))
    <div class="col-lg-5">
        <form method="POST" action="{{ route('reseller.nagad.pay') }}" class="card h-100">
            @csrf
            <div class="card-header"><h3 class="card-title">Pay with Nagad (auto)</h3></div>
            <div class="card-body">
                <div class="mb-3"><label class="form-label">Amount (৳)</label>
                    <input type="number" step="1" min="50" max="100000" name="amount" class="form-control" placeholder="Minimum ৳50" required></div>
                <div class="text-secondary small">Payment sofol hole balance e <b>auto jug</b> hobe.</div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-orange">Pay with Nagad</button></div>
        </form>
    </div>
    @endif

    <div class="col-lg-7">
        <form method="POST" action="{{ route('reseller.fund.request') }}" class="card h-100">
            @csrf
            <div class="card-header"><h3 class="card-title">Nagad / Rocket / bKash send money / Bank</h3></div>
            <div class="card-body">
                @if ($pay)
                    <div class="alert alert-info">
                        Prothome company er number e taka pathao, tarpor niche TrxID submit koro:
                        <ul class="mb-0 mt-1">
                            @foreach ($pay as $k => $v)
                                <li><b>{{ ucfirst($k) }}:</b> {{ $v }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if ($errors->any() && ! $errors->has('amount'))
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Method</label>
                        <select name="method" class="form-select">
                            @foreach (['nagad', 'bkash', 'rocket', 'bank'] as $m)
                                <option value="{{ $m }}" @selected(old('method') === $m)>{{ ucfirst($m) }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-4"><label class="form-label">Amount (৳)</label>
                        <input type="number" step="1" name="amount" value="{{ old('amount') }}" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label">TrxID</label>
                        <input name="trx_id" value="{{ old('trx_id') }}" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label">Sender number (optional)</label>
                        <input name="sender_number" value="{{ old('sender_number') }}" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Note (optional)</label>
                        <input name="note" value="{{ old('note') }}" class="form-control"></div>
                </div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Submit request</button></div>
        </form>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">My requests</h3></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Date</th><th>Method</th><th>TrxID</th><th class="text-end">Amount</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($requests as $r)
                        @php $b = ['pending' => 'bg-yellow-lt', 'approved' => 'bg-green-lt', 'rejected' => 'bg-red-lt'][$r->status] ?? 'bg-secondary-lt'; @endphp
                        <tr>
                            <td>{{ $r->created_at->format('d M, h:i A') }}</td>
                            <td>{{ ucfirst($r->method) }}</td>
                            <td><code>{{ $r->trx_id }}</code></td>
                            <td class="text-end">৳ {{ number_format($r->amount) }}</td>
                            <td><span class="badge {{ $b }}">{{ ucfirst($r->status) }}</span>@if ($r->admin_note)<div class="text-secondary small">{{ $r->admin_note }}</div>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-4">Kono request nai.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">bKash payments</h3></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Date</th><th>TrxID</th><th class="text-end">Amount</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($topups as $t)
                        @php $b = ['completed' => 'bg-green-lt', 'failed' => 'bg-red-lt', 'cancelled' => 'bg-secondary-lt', 'check' => 'bg-orange-lt'][$t->status] ?? 'bg-yellow-lt'; @endphp
                        <tr>
                            <td>{{ $t->created_at->format('d M, h:i A') }}</td>
                            <td>{{ $t->trx_id ?: '-' }}</td>
                            <td class="text-end">৳ {{ number_format($t->amount) }}</td>
                            <td><span class="badge {{ $b }}">{{ $t->status === 'check' ? 'Check needed' : ucfirst($t->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary py-4">Kono payment nai.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

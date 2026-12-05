@extends('layouts.admin')

@section('title', 'Referral Management')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-0">Referral Program &amp; Monthly Leaderboard</h4>
            <small class="text-muted">Manage referrals, issue reward points, and award monthly top referrer prizes.</small>
        </div>
        <form method="GET" action="{{ route('referrals.index') }}" class="d-flex flex-wrap gap-2">
            <input type="month" name="month" value="{{ $selectedMonth }}" class="form-control form-control-sm">
            <select name="status" class="form-select form-select-sm" style="width: auto;">
                <option value="">All Statuses</option>
                <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                <option value="qualified" @selected(request('status') === 'qualified')>Qualified</option>
                <option value="rewarded" @selected(request('status') === 'rewarded')>Rewarded</option>
            </select>
            <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        </form>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Active Referral Codes</div>
                    <div class="fs-4 fw-bold">{{ number_format($stats['total_codes']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Referrals ({{ $selectedMonth }})</div>
                    <div class="fs-4 fw-bold">{{ number_format($stats['month_referrals']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Rewarded ({{ $selectedMonth }})</div>
                    <div class="fs-4 fw-bold text-success">{{ number_format($stats['month_rewarded']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Points Issued ({{ $selectedMonth }})</div>
                    <div class="fs-4 fw-bold text-primary">{{ number_format($stats['month_points_issued'], 2) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Referrals List ({{ $selectedMonth }})</div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Referrer</th>
                                <th>Code</th>
                                <th>Referred</th>
                                <th>Status</th>
                                <th>Points</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($referrals as $ref)
                                <tr>
                                    <td>{{ $ref->id }}</td>
                                    <td>{{ $ref->referrer->name ?? $ref->referrer->username ?? ('#' . $ref->referrer_customer_id) }}</td>
                                    <td><code>{{ $ref->referral_code }}</code></td>
                                    <td>
                                        <div>{{ $ref->referred_name ?: '-' }}</div>
                                        <small class="text-muted">{{ $ref->referred_phone ?: '' }}</small>
                                    </td>
                                    <td>
                                        @if($ref->status === 'rewarded')
                                            <span class="badge bg-success">Rewarded</span>
                                        @elseif($ref->status === 'qualified')
                                            <span class="badge bg-info text-dark">Qualified</span>
                                        @else
                                            <span class="badge bg-warning text-dark">Pending</span>
                                        @endif
                                    </td>
                                    <td>{{ number_format((float) $ref->reward_amount, 2) }}</td>
                                    <td>
                                        @if($ref->status === 'pending')
                                            <form method="POST" action="{{ route('referrals.qualify', $ref) }}" class="d-flex gap-1">
                                                @csrf
                                                <input type="number" step="0.01" min="1" name="reward_points" value="100" class="form-control form-control-sm" style="width: 85px;">
                                                <button type="submit" class="btn btn-sm btn-success">Reward</button>
                                            </form>
                                        @else
                                            <span class="text-muted small">Done</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No referrals found for this filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($referrals->hasPages())
                    <div class="card-footer bg-white">
                        {{ $referrals->links() }}
                    </div>
                @endif
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">Monthly Top Referral Leaderboard ({{ $selectedMonth }})</div>
                <ul class="list-group list-group-flush">
                    @forelse($leaderboard as $entry)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-dark me-2">#{{ $entry->rank }}</span>
                                <strong>{{ $entry->referrer->name ?? $entry->referrer->username ?? ('#' . $entry->referrer_customer_id) }}</strong>
                                <div class="small text-muted">Successful: {{ $entry->successful_count }}</div>
                            </div>
                            <span class="badge bg-primary rounded-pill">{{ number_format((float) $entry->total_rewards, 0) }} pts</span>
                        </li>
                    @empty
                        <li class="list-group-item text-muted small">No qualified referrals in {{ $selectedMonth }}.</li>
                    @endforelse
                </ul>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Award Monthly #1 Prize</div>
                <div class="card-body">
                    @if($monthlyPrizeAwarded)
                        <div class="alert alert-info mb-0 small">
                            Prize already awarded for <strong>{{ $selectedMonth }}</strong> to
                            <strong>{{ $monthlyPrizeAwarded->customer->name ?? ('#' . $monthlyPrizeAwarded->customer_id) }}</strong>
                            ({{ number_format((float) $monthlyPrizeAwarded->discount_amount, 2) }} pts).
                        </div>
                    @else
                        <form method="POST" action="{{ route('referrals.award-prize') }}">
                            @csrf
                            <input type="hidden" name="month_key" value="{{ $selectedMonth }}">
                            <div class="mb-2">
                                <label class="form-label small">Bonus Points</label>
                                <input type="number" step="0.01" min="1" name="prize_points" value="500" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small">Notes (Optional)</label>
                                <input type="text" name="notes" placeholder="Top referrer monthly reward" class="form-control form-control-sm">
                            </div>
                            <button type="submit" class="btn btn-sm btn-warning w-100 fw-semibold">Award #1 Top Referrer</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

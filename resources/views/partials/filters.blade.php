@php $lk = fn ($t) => $lookups->get($t, collect()); @endphp
<form method="GET" id="filter-form">
    <div class="row g-2">
        @if ($mode === 'billing')
            <div class="col-md-2"><label class="form-label">Month</label>
                <input type="month" name="month" value="{{ request('month', now()->format('Y-m')) }}" class="form-control"></div>
        @endif
        <div class="col-md-3"><label class="form-label">Search</label>
            <input name="q" value="{{ request('q') }}" class="form-control" placeholder="Name, phone, PPPoE ID, code"></div>
        <div class="col-md-2"><label class="form-label">Server</label>
            <select name="router" class="form-select">
                <option value="">All</option>
                @foreach ($routers as $r)
                    <option value="{{ $r }}" @selected(request('router') === $r)>{{ $r }}</option>
                @endforeach
            </select></div>
        <div class="col-md-2"><label class="form-label">Package</label>
            <select name="package" class="form-select">
                <option value="">All</option>
                @foreach ($packages as $p)
                    <option value="{{ $p->id }}" @selected((string) request('package') === (string) $p->id)>{{ $p->name }}</option>
                @endforeach
            </select></div>
        @foreach ([['zone', 'Zone'], ['sub_zone', 'Sub zone'], ['box', 'Box'], ['protocol_type', 'Protocol type'], ['client_type', 'Client type'], ['connection_type', 'Connection type'], ['billing_status', 'Billing status'], ['profile', 'Profile']] as $f)
            <div class="col-md-2"><label class="form-label">{{ $f[1] }}</label>
                <select name="{{ $f[0] }}" id="f-{{ $f[0] }}" class="form-select">
                    <option value="">All</option>
                    @foreach ($lk($f[0]) as $l)
                        <option value="{{ $l->id }}" data-parent="{{ $l->parent_id }}" @selected((string) request($f[0]) === (string) $l->id)>{{ $l->name }}</option>
                    @endforeach
                </select></div>
        @endforeach

        @if ($mode === 'billing')
            <div class="col-md-2"><label class="form-label">Payment status</label>
                <select name="payment_status" class="form-select">
                    <option value="">All</option>
                    @foreach (['paid', 'partial', 'unpaid'] as $s)
                        <option value="{{ $s }}" @selected(request('payment_status', request('status')) === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select></div>
            <div class="col-md-2"><label class="form-label">Client status</label>
                <select name="client_status" class="form-select">
                    <option value="">All</option>
                    @foreach (['active', 'suspended', 'disconnected'] as $s)
                        <option value="{{ $s }}" @selected(request('client_status') === $s)>{{ $s === 'disconnected' ? 'Left' : ucfirst($s) }}</option>
                    @endforeach
                </select></div>
        @else
            <div class="col-md-2"><label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    @foreach (['active', 'suspended', 'disconnected'] as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s === 'disconnected' ? 'Left' : ucfirst($s) }}</option>
                    @endforeach
                </select></div>
            <div class="col-md-2"><label class="form-label">VIP</label>
                <select name="vip" class="form-select"><option value="">All</option>
                    <option value="yes" @selected(request('vip') === 'yes')>VIP</option><option value="no" @selected(request('vip') === 'no')>Not VIP</option></select></div>
            <div class="col-md-2"><label class="form-label">Waiver</label>
                <select name="waiver" class="form-select"><option value="">All</option>
                    <option value="yes" @selected(request('waiver') === 'yes')>Waiver</option><option value="no" @selected(request('waiver') === 'no')>Not waiver</option></select></div>
            <div class="col-md-2"><label class="form-label">Bill date expired</label>
                <select name="expired" class="form-select"><option value="">All</option>
                    <option value="yes" @selected(request('expired') === 'yes')>Expired (active)</option></select></div>
            <div class="col-md-2"><label class="form-label">From date</label>
                <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control"></div>
            <div class="col-md-2"><label class="form-label">To date</label>
                <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control"></div>
        @endif
        <div class="col-md-2"><label class="form-label">Mikrotik status</label>
            <select name="m_status" class="form-select"><option value="">All</option>
                <option value="enabled" @selected(request('m_status') === 'enabled')>Enabled</option>
                <option value="disabled" @selected(request('m_status') === 'disabled')>Disabled</option></select></div>
        <div class="col-md-2"><label class="form-label">From ex. date</label>
            <input type="date" name="ex_from" value="{{ request('ex_from') }}" class="form-control"></div>
        <div class="col-md-2"><label class="form-label">To ex. date</label>
            <input type="date" name="ex_to" value="{{ request('ex_to') }}" class="form-control"></div>
    </div>
    <div class="mt-3 d-flex gap-2">
        <button class="btn btn-primary">Filter</button>
        <a href="{{ url()->current() }}" class="btn btn-outline-secondary">Reset</a>
    </div>
</form>
<script>
(function () {
    var pairs = [['f-zone', 'f-sub_zone'], ['f-sub_zone', 'f-box']];
    function apply(pid, cid) {
        var p = document.getElementById(pid), c = document.getElementById(cid);
        if (!p || !c) return;
        var v = p.value;
        Array.prototype.forEach.call(c.options, function (o) {
            if (!o.value) return;
            var show = !v || o.getAttribute('data-parent') === v;
            o.hidden = !show; o.disabled = !show;
        });
        if (c.selectedOptions.length && c.selectedOptions[0].disabled) { c.value = ''; }
    }
    pairs.forEach(function (x) {
        var p = document.getElementById(x[0]);
        if (!p) return;
        p.addEventListener('change', function () {
            apply(x[0], x[1]);
            var c = document.getElementById(x[1]);
            if (c) c.dispatchEvent(new Event('change'));
        });
    });
    pairs.forEach(function (x) { apply(x[0], x[1]); });
})();
</script>

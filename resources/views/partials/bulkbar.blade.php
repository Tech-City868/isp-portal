@php
    $lkTypes = ['zone', 'district', 'upazila', 'client_type', 'connection_type', 'protocol_type', 'billing_status', 'profile'];
@endphp
<form method="POST" action="{{ route('bulk.apply') }}" id="bulk-form" data-total="{{ $total }}" class="card card-body mb-3">
    @csrf
    <input type="hidden" name="source" value="{{ $source }}">
    <input type="hidden" name="filters" value="{{ $qs }}">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Bulk action</label>
            <select name="action" id="bulk-action" class="form-select">
                <option value="">Select action</option>
                @foreach ($actions as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            @foreach ($actions as $key => $label)
                @if ($key === 'package')
                    <div class="bulk-val d-none" data-action="package"><label class="form-label">Package</label>
                        <select name="value" class="form-select" disabled>
                            @foreach ($packages as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                        </select></div>
                @elseif ($key === 'status')
                    <div class="bulk-val d-none" data-action="status"><label class="form-label">Status</label>
                        <select name="value" class="form-select" disabled>
                            <option value="active">Active</option><option value="suspended">Suspended</option><option value="disconnected">Left</option>
                        </select></div>
                @elseif (in_array($key, $lkTypes, true))
                    <div class="bulk-val d-none" data-action="{{ $key }}"><label class="form-label">{{ config("lookups.$key.label") }}</label>
                        <select name="value" class="form-select" disabled>
                            @foreach ($lookups->get($key, collect()) as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach
                        </select></div>
                @elseif ($key === 'router')
                    <div class="bulk-val d-none" data-action="router"><label class="form-label">Notun server</label>
                        <select name="value" class="form-select" disabled>
                            @foreach (\App\Services\ServerList::names() as $srv)<option value="{{ $srv }}">{{ $srv }}</option>@endforeach
                        </select></div>
                @elseif (in_array($key, ['delete', 'delete_force'], true))
                    <div class="bulk-val d-none" data-action="{{ $key }}"><label class="form-label text-danger">Confirm: <b>DELETE</b> likho</label>
                        <input type="text" name="value" class="form-control" autocomplete="off" disabled></div>
                @elseif ($key === 'grace')
                    <div class="bulk-val d-none" data-action="grace"><label class="form-label">Extension (koto din)</label>
                        <input type="number" name="value" min="1" max="60" value="3" class="form-control" disabled></div>
                @elseif ($key === 'left')
                    <div class="bulk-val d-none" data-action="left"><label class="form-label">Left er karon (optional)</label>
                        <input type="text" name="value" maxlength="200" class="form-control" disabled></div>
                @elseif ($key === 'extend_days')
                    <div class="bulk-val d-none" data-action="extend_days"><label class="form-label">Koto din</label>
                        <input type="number" name="value" min="1" max="365" value="7" class="form-control" disabled></div>
                @elseif ($key === 'extend_to')
                    <div class="bulk-val d-none" data-action="extend_to"><label class="form-label">Notun expiry date</label>
                        <input type="date" name="value" class="form-control" disabled></div>
                @elseif ($key === 'sms')
                    <div class="bulk-val d-none" data-action="sms"><label class="form-label">SMS</label>
                        <input type="text" name="value" maxlength="300" class="form-control" placeholder="Message (max 300)" disabled></div>
                @endif
            @endforeach
        </div>
        <div class="col-md-3">
            <label class="form-label">Kon gulo te</label>
            <div class="d-flex gap-3">
                <label class="form-check mb-0"><input type="radio" name="scope" value="selected" class="form-check-input" checked><span class="form-check-label">Selected (<span id="sel-count">0</span>)</span></label>
                <label class="form-check mb-0"><input type="radio" name="scope" value="filtered" class="form-check-input"><span class="form-check-label">Shob {{ number_format($total) }} ta (filter)</span></label>
            </div>
        </div>
        <div class="col-md-3 text-md-end"><button class="btn btn-dark">Apply</button></div>
    </div>
</form>
<script>
(function () {
    var form = document.getElementById('bulk-form');
    if (!form) return;
    var sel = document.getElementById('bulk-action');
    var vals = form.querySelectorAll('.bulk-val');
    function sync() {
        vals.forEach(function (v) {
            var on = v.getAttribute('data-action') === sel.value;
            v.classList.toggle('d-none', !on);
            v.querySelectorAll('[name=value]').forEach(function (i) { i.disabled = !on; });
        });
    }
    sel.addEventListener('change', sync); sync();
    document.querySelectorAll('[data-bulk]').forEach(function (b) {
        b.addEventListener('click', function () {
            sel.value = b.getAttribute('data-bulk');
            sel.dispatchEvent(new Event('change'));
            var sc = b.getAttribute('data-scope');
            if (sc) { var r = form.querySelector('[name=scope][value=' + sc + ']'); if (r) r.checked = true; }
            form.scrollIntoView({ behavior: 'smooth', block: 'center' });
            sel.focus();
        });
    });
    var all = document.getElementById('check-all');
    function checks() { return document.querySelectorAll('.row-check'); }
    function count() {
        var n = 0; checks().forEach(function (c) { if (c.checked) n++; });
        document.getElementById('sel-count').textContent = n; return n;
    }
    if (all) all.addEventListener('change', function () { checks().forEach(function (c) { c.checked = all.checked; }); count(); });
    checks().forEach(function (c) { c.addEventListener('change', count); });
    form.addEventListener('submit', function (e) {
        if (!sel.value) { e.preventDefault(); alert('Age ekta action select koro.'); return; }
        var scope = form.querySelector('[name=scope]:checked').value;
        var n = count();
        if (scope === 'selected' && n === 0) { e.preventDefault(); alert('Kono row select kora nai.'); return; }
        var label = sel.options[sel.selectedIndex].text;
        var msg = label + ': ' + (scope === 'filtered' ? 'filter kora shob ' + form.getAttribute('data-total') : n) + ' ta e apply hobe. Continue?';
        if (!confirm(msg)) e.preventDefault();
    });
    count();
})();
</script>

<div class="modal modal-blur fade" id="{{ $exportId }}" tabindex="-1" aria-hidden="true"
     data-excel="{{ $excelUrl }}" data-pdf="{{ $pdfUrl }}" data-qs="{{ $qs }}">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Download {{ $exportTitle }}</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" data-export-all>
                    <span class="form-check-label fw-bold">Select all</span>
                </label>
                <div class="row g-2">
                    @foreach ($exportCols as $key => $col)
                        <div class="col-6 col-md-3">
                            <label class="form-check">
                                <input type="checkbox" class="form-check-input" data-export-col value="{{ $key }}" @checked($col[1])>
                                <span class="form-check-label">{{ $col[0] }}</span>
                            </label>
                        </div>
                    @endforeach
                </div>
                @if (isset($exportCols['password']))
                    <div class="text-secondary small mt-3">Password column default e tick kora nai. File e password thakle shabdhane rakhbe.</div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-info" data-export-go>Download</button>
                <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var m = document.getElementById('{{ $exportId }}');
    if (!m) return;
    var mode = 'excel';
    var all = m.querySelector('[data-export-all]');
    var cols = m.querySelectorAll('[data-export-col]');
    var go = m.querySelector('[data-export-go]');
    function syncAll() { var n = 0; cols.forEach(function (c) { if (c.checked) n++; }); all.checked = n === cols.length; }
    all.addEventListener('change', function () { cols.forEach(function (c) { c.checked = all.checked; }); });
    cols.forEach(function (c) { c.addEventListener('change', syncAll); });
    syncAll();
    m.addEventListener('show.bs.modal', function (e) {
        mode = (e.relatedTarget && e.relatedTarget.getAttribute('data-export-mode')) || 'excel';
        go.textContent = mode === 'pdf' ? 'Download PDF' : 'Download Excel';
    });
    go.addEventListener('click', function () {
        var sel = [];
        cols.forEach(function (c) { if (c.checked) sel.push(c.value); });
        if (!sel.length) { alert('Kom-pokkhe ekta column select koro.'); return; }
        var base = mode === 'pdf' ? m.getAttribute('data-pdf') : m.getAttribute('data-excel');
        var qs = m.getAttribute('data-qs');
        var url = base + '?' + (qs ? qs + '&' : '') + 'cols=' + encodeURIComponent(sel.join(','));
        var inst = window.bootstrap && window.bootstrap.Modal ? window.bootstrap.Modal.getInstance(m) : null;
        if (inst) inst.hide();
        if (mode === 'pdf') { window.open(url, '_blank'); } else { window.location.href = url; }
    });
})();
</script>

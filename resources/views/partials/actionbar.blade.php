@php
    $kind = $kind ?? 'clients';
    $cols = $kind === 'invoices' ? \App\Support\ExportColumns::invoices() : \App\Support\ExportColumns::clients();
@endphp
<div class="card mb-3">
    <div class="card-body py-2">
        <div class="btn-bar">
            <button type="button" class="btn btn-navy" data-bs-toggle="modal" data-bs-target="#export-modal" data-export-mode="excel"><x-icon name="file" /> Generate Excel</button>
            <button type="button" class="btn btn-navy" data-bs-toggle="modal" data-bs-target="#export-modal" data-export-mode="pdf"><x-icon name="file-text" /> Generate PDF</button>
            @foreach ($items as $it)
                @if ($it[0] === '__print')
                    <button type="button" id="btn-print-selected" class="btn btn-navy"><x-icon name="download" /> {{ $it[1] }}</button>
                @else
                    <button type="button" class="btn btn-navy" data-bulk="{{ $it[0] }}" @if (! empty($it[3])) data-scope="{{ $it[3] }}" @endif><x-icon :name="$it[2]" /> {{ $it[1] }}</button>
                @endif
            @endforeach
            <form method="POST" action="{{ route('clients.sync') }}" class="d-inline" onsubmit="return confirm('Server set thaka shob client router e push (queue) hobe, router e thaka secret er password/profile bodle jabe. Age 2-3 test user diye check korecho?')">
                @csrf
                <button class="btn btn-navy"><x-icon name="refresh" /> Sync clients &amp; servers</button>
            </form>
        </div>
    </div>
</div>
@include('partials.export-modal', [
    'exportId' => 'export-modal',
    'exportTitle' => $kind === 'invoices' ? 'Billing list' : 'Client list',
    'exportCols' => $cols,
    'excelUrl' => route($kind === 'invoices' ? 'export.invoices' : 'export.clients'),
    'pdfUrl' => route($kind === 'invoices' ? 'print.invoices' : 'print.clients'),
    'qs' => $qs,
])

@extends('layouts.admin')
@section('pretitle', 'MikroTik server')
@section('title', 'Server backup')
@section('actions')
    <form method="POST" action="{{ route('mikrotik.backup.run') }}">@csrf<button class="btn btn-primary"><x-icon name="database" /> Backup now</button></form>
@endsection
@section('content')
@php $db = config('database.connections.' . config('database.default') . '.database'); @endphp
<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card">
            <div class="table-responsive">
                <table class="table card-table table-vcenter table-compact">
                    <thead><tr><th>File</th><th>Date</th><th class="text-end">Size</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    @forelse ($files as $f)
                        <tr>
                            <td class="fw-bold">{{ $f['name'] }}</td>
                            <td>{{ \Illuminate\Support\Carbon::createFromTimestamp($f['time'])->format('d M Y, h:i A') }}</td>
                            <td class="text-end">{{ number_format($f['size'] / 1048576, 2) }} MB</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('mikrotik.backup.download', $f['name']) }}" class="btn btn-sm btn-outline-primary">Download</a>
                                <form method="POST" action="{{ route('mikrotik.backup.destroy', $f['name']) }}" class="d-inline" onsubmit="return confirm('Backup delete korbe?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary py-4">Ekhono backup nai. "Backup now" chapo.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer text-secondary small">Free disk: {{ $free ? number_format($free / 1073741824, 1) . ' GB' : '-' }} · Roj raat 2:30 e auto backup, shesh {{ config('isp.backup_keep') }} ta thake.</div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3"><div class="card-header"><h3 class="card-title">Restore (terminal theke)</h3></div>
            <div class="card-body"><div class="text-secondary small mb-2">Restore web theke hoy na (bhul kore data muche jawar jhuki). Server terminal e:</div>
                <textarea rows="3" class="form-control font-monospace" readonly>gunzip &lt; /var/www/isp-portal/storage/app/backups/FILE.sql.gz | sudo mysql {{ $db }}</textarea></div></div>
        <div class="card"><div class="card-body text-secondary small">
            <b>Gurutwopurno:</b> backup ekhane server er vitore. Server nosto hole eo jabe. Kichu kichu din <b>Download</b> kore tomar PC/Google Drive e rakho.
        </div></div>
    </div>
</div>
@endsection

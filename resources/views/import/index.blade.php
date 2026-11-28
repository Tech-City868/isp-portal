@extends('layouts.admin')
@section('pretitle', 'MikroTik server')
@section('title', $kind === 'csv' ? 'Bulk client import' : 'Import from MikroTik')
@section('content')
<div class="row row-cards">
    <div class="col-lg-7">
        @if ($kind === 'csv')
            <form method="POST" action="{{ route('import.upload') }}" enctype="multipart/form-data" class="card">
                @csrf<input type="hidden" name="kind" value="csv">
                <div class="card-header"><h3 class="card-title">CSV file upload</h3>
                    <div class="card-actions"><a href="{{ route('import.template') }}" class="btn btn-sm btn-navy"><x-icon name="download" /> Template</a></div></div>
                <div class="card-body">
                    <input type="file" name="file" class="form-control mb-3" accept=".csv,.txt">
                    <div class="text-secondary small">
                        Column: <b>username</b> (must), password, name, phone, <b>package</b>, email, address, zone, client_type, connection_type, district, upazila, router, expiry_date, connection_date, nid, remarks, mac.<br>
                        Excel hole <b>Save as → CSV UTF-8</b>. Date <code>2026-12-10</code> ba <code>10/12/2026</code> (din/mash/bochor). Zone/Type/District nam portal er Configuration er nam er sathe mille tobei boshe. Password faka hole 6 digit random.
                    </div>
                </div>
                <div class="card-footer text-end"><button class="btn btn-primary">Upload & preview</button></div>
            </form>
        @else
            <form method="POST" action="{{ route('import.upload') }}" enctype="multipart/form-data" class="card">
                @csrf<input type="hidden" name="kind" value="secrets">
                <div class="card-header"><h3 class="card-title">MikroTik PPPoE secret</h3></div>
                <div class="card-body">
                    <div class="mb-3"><label class="form-label">Export file (.rsc / .txt)</label><input type="file" name="file" class="form-control"></div>
                    <div class="mb-1"><label class="form-label">Ba export er text paste koro</label><textarea name="paste" rows="7" class="form-control font-monospace" placeholder="/ppp secret&#10;add name=user1 password=123456 profile=Family-700-30M service=pppoe comment=&quot;Karim 01711223344&quot;"></textarea></div>
                </div>
                <div class="card-footer text-end"><button class="btn btn-primary">Upload & preview</button></div>
            </form>
        @endif
    </div>
    <div class="col-lg-5">
        @if ($kind !== 'csv')
            <div class="card mb-3"><div class="card-header"><h3 class="card-title">Router theke export kora</h3></div><div class="card-body">
                <div class="text-secondary small mb-2">Router er Terminal e (jei version er):</div>
                <b>RouterOS v7:</b><textarea rows="2" class="form-control font-monospace mb-2" readonly>/ppp secret export compact show-sensitive file=secrets</textarea>
                <b>RouterOS v6:</b><textarea rows="2" class="form-control font-monospace mb-2" readonly>/ppp secret export compact file=secrets</textarea>
                <div class="text-secondary small">Tarpor Winbox → <b>Files</b> theke <code>secrets.rsc</code> download kore ekhane upload koro. (v7 e <code>show-sensitive</code> na dile password ashe na.)</div>
            </div></div>
        @endif
        <div class="card"><div class="card-header"><h3 class="card-title">Ager import</h3></div>
            <div class="list-group list-group-flush">
                @forelse ($batches as $b)
                    <a href="{{ route('import.show', $b->id) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                        <span>#{{ $b->id }} · {{ $b->filename }} <span class="text-secondary small">({{ $b->total }})</span></span>
                        <span class="badge {{ $b->status === 'done' ? 'bg-green-lt' : 'bg-yellow-lt' }}">{{ $b->status === 'done' ? $b->created . ' toiri' : $b->status }}</span>
                    </a>
                @empty
                    <div class="list-group-item text-secondary">Ekhono kono import nai.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@extends('layouts.admin')
@section('pretitle', $cfg['pretitle'] ?? 'Report')
@section('title', $cfg['title'])
@section('actions')
    <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-navy"><x-icon name="file" /> Excel (CSV)</a>
    <button type="button" class="btn btn-navy" onclick="window.print()"><x-icon name="file-text" /> Print / PDF</button>
@endsection
@section('content')
@if (! empty($cfg['filters']))
<div class="card mb-3 d-print-none"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        @foreach ($cfg['filters'] as $f)
            @php $val = request($f['name'], $f['default'] ?? ''); @endphp
            <div class="col-6 col-md-2">
                <label class="form-label">{{ $f['label'] }}</label>
                @if ($f['type'] === 'select')
                    <select name="{{ $f['name'] }}" class="form-select">
                        @foreach ($f['options'] as $k => $v)<option value="{{ $k }}" @selected((string) $val === (string) $k)>{{ $v }}</option>@endforeach
                    </select>
                @else
                    <input type="{{ $f['type'] }}" name="{{ $f['name'] }}" value="{{ $val }}" class="form-control" @if ($f['type'] === 'number') step="0.01" @endif>
                @endif
            </div>
        @endforeach
        <div class="col-auto"><button class="btn btn-primary">Show</button></div>
    </form>
</div></div>
@endif

@if (! empty($cfg['tiles']))
<div class="row g-2 mb-3">
    @foreach ($cfg['tiles'] as $t)
        <div class="col-6 col-lg-3"><x-tile size="sm" :label="$t['label']" :value="$t['value']" :color="$t['color']" :icon="$t['icon']" /></div>
    @endforeach
</div>
@endif

@foreach ($cfg['sections'] as $s)
    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">{{ $s['title'] ?? '' }}</h3></div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter table-compact">
                <thead><tr>
                    @foreach ($s['columns'] as $col)<th class="{{ in_array($col[1] ?? 'text', ['money', 'int'], true) ? 'text-end' : '' }}">{{ $col[0] }}</th>@endforeach
                </tr></thead>
                <tbody>
                @forelse (array_slice($s['rows'], 0, 500) as $row)
                    <tr>
                        @foreach ($s['columns'] as $ci => $col)
                            @php $v = $row[$ci] ?? ''; $t = $col[1] ?? 'text'; @endphp
                            <td class="{{ in_array($t, ['money', 'int'], true) ? 'text-end' : '' }}">
                                @if (is_array($v))<a href="{{ $v[1] }}">{{ $v[0] }}</a>
                                @elseif ($t === 'money' && $v !== '' && $v !== null){{ number_format((float) $v, 2) }}
                                @elseif ($t === 'int' && $v !== '' && $v !== null){{ number_format((float) $v) }}
                                @else{{ $v }}@endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($s['columns']) }}" class="text-center text-secondary py-4">Kono data nai.</td></tr>
                @endforelse
                @if (! empty($s['total']))
                    <tr class="fw-bold">
                        @foreach ($s['columns'] as $ci => $col)
                            @php $v = $s['total'][$ci] ?? ''; $t = $col[1] ?? 'text'; @endphp
                            <td class="{{ in_array($t, ['money', 'int'], true) ? 'text-end' : '' }}">
                                @if ($v !== '' && $t === 'money'){{ number_format((float) $v, 2) }}@elseif ($v !== '' && $t === 'int'){{ number_format((float) $v) }}@else{{ $v }}@endif
                            </td>
                        @endforeach
                    </tr>
                @endif
                </tbody>
            </table>
        </div>
        @if (count($s['rows']) > 500)
            <div class="card-footer text-secondary small">Prothom 500 ta dekhano hocche ({{ number_format(count($s['rows'])) }} ta ache). Puro data Excel (CSV) e.</div>
        @endif
    </div>
@endforeach
@if (! empty($cfg['note']))<div class="text-secondary small mb-3">{{ $cfg['note'] }}</div>@endif
@endsection

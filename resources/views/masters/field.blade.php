@php $type = $f['type'] ?? 'text'; $sm = ($small ?? false); @endphp
@if ($type === 'select')
    <select name="{{ $f['key'] }}" class="form-select {{ $sm ? 'form-select-sm' : '' }}" @if ($sm) style="width:170px" @endif>
        <option value="">-</option>
        @foreach ($options as $k => $v)<option value="{{ $k }}" @selected((string) $value === (string) $k)>{{ $v }}</option>@endforeach
    </select>
@else
    <input type="{{ $type === 'number' ? 'number' : 'text' }}" @if ($type === 'number') step="0.01" @endif name="{{ $f['key'] }}" value="{{ $value }}"
           class="form-control {{ $sm ? 'form-control-sm' : '' }}" @if ($sm) style="width:{{ $type === 'number' ? '110' : '170' }}px" placeholder="{{ $f['label'] }}" @endif>
@endif

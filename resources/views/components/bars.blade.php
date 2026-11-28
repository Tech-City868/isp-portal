@props(['series', 'money' => false, 'height' => 230])
@php
    $max = max(1, collect($series)->max('value'));
    $fmt = fn ($v) => $money && $v >= 1000 ? number_format($v / 1000, 1) . 'k' : number_format($v);
@endphp
<div class="chart-bars" style="height: {{ $height }}px">
    @foreach ($series as $i => $s)
        <div class="bar bar-c{{ $i % 6 }}" style="height: {{ max(3, round($s['value'] / $max * 92)) }}%" title="{{ $s['label'] }}: {{ number_format($s['value']) }}">{{ $s['value'] > 0 ? $fmt($s['value']) : '' }}</div>
    @endforeach
</div>
<div class="chart-labels">
    @foreach ($series as $s)
        <div>{{ $s['label'] }}</div>
    @endforeach
</div>

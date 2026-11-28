@props(['label', 'value', 'color' => 'cyan', 'icon' => 'users', 'caption' => null, 'href' => null, 'size' => null])
<a href="{{ $href ?: 'javascript:void(0)' }}" class="tile tile-{{ $color }} {{ $size === 'sm' ? 'tile-sm' : '' }} d-block text-decoration-none h-100">
    <div class="tile-body">
        <span class="tile-icon"><x-icon :name="$icon" /></span>
        <div style="min-width:0">
            <div class="tile-value">{{ $value }}</div>
            <div class="tile-label">{{ $label }}</div>
        </div>
    </div>
    @if ($caption)
        <div class="tile-foot">{{ $caption }}</div>
    @endif
</a>

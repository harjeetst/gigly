@props(['label', 'value', 'hint' => null])
<div class="card">
    <p class="hint">{{ $label }}</p>
    <p class="mt-1 text-2xl font-semibold tabular-nums">{{ $value }}</p>
    @if ($hint)<p class="mt-1 text-xs text-soft">{{ $hint }}</p>@endif
</div>

@props(['rows' => 3])
<div {{ $attributes->class('space-y-3') }} role="status" aria-label="{{ __('Loading') }}">
    @for ($i = 0; $i < $rows; $i++)
        <div class="card space-y-3"><div class="skeleton h-4 w-2/3"></div><div class="skeleton h-3 w-full"></div><div class="skeleton h-3 w-1/2"></div></div>
    @endfor
</div>

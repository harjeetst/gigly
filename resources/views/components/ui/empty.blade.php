@props(['title', 'text' => null])
<div {{ $attributes->class('rounded-2xl border border-dashed border-line px-6 py-12 text-center') }}>
    <p class="font-semibold">{{ $title }}</p>
    @if ($text)<p class="hint mt-1">{{ $text }}</p>@endif
    <div class="mt-4 empty:hidden">{{ $slot }}</div>
</div>

@props(['at', 'format' => 'M j, Y H:i', 'relative' => false])
@if ($at)
    @php $local = $at->setTimezone(auth()->user()?->timezone ?? config('app.timezone')); @endphp
    <time datetime="{{ $at->toIso8601String() }}" title="{{ $local->format('M j, Y H:i T') }}" {{ $attributes }}>{{ $relative ? $at->diffForHumans() : $local->format($format) }}</time>
@else
    <span {{ $attributes }}>—</span>
@endif

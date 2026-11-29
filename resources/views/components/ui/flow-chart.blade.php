@props(['flow', 'currency'])
@php
    use App\Domain\Shared\ValueObjects\Money;
    $max = max(1, ...array_map(fn ($m) => max($m['in'], $m['out']), $flow));
@endphp
<figure>
    <div class="flex h-40 items-end gap-3" aria-hidden="true">
        @foreach ($flow as $month)
            <div class="flex h-full flex-1 flex-col justify-end">
                <div class="flex h-full items-end justify-center gap-1">
                    <div class="w-3 rounded-t bg-brand-500" style="height: {{ intdiv($month['in'] * 100, $max) }}%" title="{{ __('In') }} {{ Money::of($month['in'], $currency) }}"></div>
                    <div class="w-3 rounded-t bg-slate-400" style="height: {{ intdiv($month['out'] * 100, $max) }}%" title="{{ __('Out') }} {{ Money::of($month['out'], $currency) }}"></div>
                </div>
                <p class="mt-1 text-center text-xs text-soft">{{ \Carbon\Carbon::createFromFormat('!Y-m', $month['month'])->format('M') }}</p>
            </div>
        @endforeach
    </div>
    <figcaption class="mt-2 flex gap-4 text-xs text-soft">
        <span><span class="inline-block size-2 rounded-full bg-brand-500"></span> {{ __('Money in') }}</span>
        <span><span class="inline-block size-2 rounded-full bg-slate-400"></span> {{ __('Money out') }}</span>
    </figcaption>
    <table class="sr-only">
        <caption>{{ __('Monthly money in and out') }}</caption>
        <tr><th>{{ __('Month') }}</th><th>{{ __('In') }}</th><th>{{ __('Out') }}</th></tr>
        @foreach ($flow as $month)<tr><td>{{ $month['month'] }}</td><td>{{ Money::of($month['in'], $currency) }}</td><td>{{ Money::of($month['out'], $currency) }}</td></tr>@endforeach
    </table>
</figure>

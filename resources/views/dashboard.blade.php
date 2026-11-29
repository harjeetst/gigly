<x-layouts.app :title="__('Dashboard')">
    <h1>{{ __('Welcome back, :name', ['name' => Str::of(auth()->user()->name)->before(' ')]) }}</h1>
</x-layouts.app>

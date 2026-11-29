@php
    $user = auth()->user();
    $links = [];
    $links[] = ['jobs.index', 'jobs.index', __('Find work')];
    if ($user) {
        $links[] = ['dashboard', 'dashboard', __('Dashboard')];
        $links[] = ['jobs.mine', 'jobs.mine', __('My jobs')];
        $links[] = ['contracts.index', 'contracts.*', __('Contracts')];
        $links[] = ['messages.index', 'messages.*', __('Messages')];
        $links[] = ['wallet.index', 'wallet.*', __('Wallet')];
        if ($user->hasRole('admin')) {
            $links[] = ['admin.dashboard', 'admin.*', __('Admin')];
        }
    }
    $links = array_filter($links, fn ($l) => Route::has($l[0]));
@endphp
<header class="sticky top-0 z-30 border-b border-line bg-surface/90 backdrop-blur" x-data="{ open: false }">
    <div class="container-page flex h-16 items-center gap-4">
        <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-bold">
            <span class="grid size-8 place-items-center rounded-xl bg-brand-600 text-white" aria-hidden="true">G</span> Gigly
        </a>
        <nav class="hidden items-center gap-1 md:flex" aria-label="{{ __('Main') }}">
            @foreach ($links as [$route, $pattern, $label])
                <a class="nav-link" href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="ml-auto flex items-center gap-1">
            <button type="button" class="btn-ghost px-2" aria-label="{{ __('Toggle dark mode') }}"
                x-on:click="const d = document.documentElement.classList.toggle('dark'); localStorage.theme = d ? 'dark' : 'light'">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/></svg>
            </button>
            @auth
                @if (Route::has('notifications.index'))
                    @php $unread = $user->unreadNotifications()->count(); @endphp
                    <a href="{{ route('notifications.index') }}" class="btn-ghost relative px-2" aria-label="{{ __('Notifications') }} ({{ $unread }})">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 9a6 6 0 1 1 12 0c0 7 3 7 3 8H3c0-1 3-1 3-8Zm4 11a2 2 0 0 0 4 0"/></svg>
                        @if ($unread)<span class="absolute -right-0.5 -top-0.5 badge bg-brand-600 px-1.5 text-white">{{ min($unread, 99) }}</span>@endif
                    </a>
                @endif
                <div class="relative" x-data="{ menu: false }" x-on:keydown.escape="menu = false">
                    <button type="button" class="btn-secondary" x-on:click="menu = !menu" :aria-expanded="menu">{{ Str::of($user->name)->before(' ') }} ▾</button>
                    <div x-cloak x-show="menu" x-on:click.outside="menu = false" class="absolute right-0 mt-2 w-52 rounded-xl border border-line bg-surface p-1 shadow-lg">
                        <a class="nav-link block" href="{{ route('profile.edit') }}">{{ __('Profile') }}</a>
                        <a class="nav-link block" href="{{ route('settings') }}">{{ __('Settings') }}</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="nav-link block w-full text-left">{{ __('Log out') }}</button>
                        </form>
                    </div>
                </div>
            @else
                <a class="btn-ghost" href="{{ route('login') }}">{{ __('Log in') }}</a>
                <a class="btn-primary" href="{{ route('register') }}">{{ __('Join') }}</a>
            @endauth
            <button type="button" class="btn-ghost px-2 md:hidden" x-on:click="open = !open" aria-label="{{ __('Menu') }}" :aria-expanded="open">☰</button>
        </div>
    </div>
    <nav x-cloak x-show="open" class="container-page flex flex-col gap-1 pb-3 md:hidden" aria-label="{{ __('Mobile') }}">
        @foreach ($links as [$route, $pattern, $label])
            <a class="nav-link" href="{{ route($route) }}">{{ $label }}</a>
        @endforeach
    </nav>
</header>

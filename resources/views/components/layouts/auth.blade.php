@props(['title'])
<x-layouts.base :title="$title">
    <main id="main" class="mx-auto flex min-h-screen w-full max-w-md flex-col justify-center px-4 py-10">
        <a href="{{ route('home') }}" class="mb-6 flex items-center justify-center gap-2 text-xl font-bold">
            <span class="grid size-9 place-items-center rounded-xl bg-brand-600 text-white" aria-hidden="true">G</span> Gigly
        </a>
        <div class="card">
            <h1 class="mb-5 text-xl!">{{ $title }}</h1>
            {{ $slot }}
        </div>
    </main>
</x-layouts.base>

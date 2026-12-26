<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard')</title>
    {{-- Load Tailwind the same way layouts/superAdmin does --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-neutral-100 text-black antialiased">
@php
    $me    = auth()->user();
    $links = [
        'user.home'    => ['Dashboard', 'M3 11l9-8 9 8M5 10v10h14V10'],
        'user.profile' => ['My profile', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0'],
    ];
@endphp

    {{-- Sidebar (top bar on mobile) --}}
    <aside class="bg-black text-white lg:fixed lg:inset-y-0 lg:left-0 lg:flex lg:w-64 lg:flex-col">
        <div class="flex h-16 items-center justify-between px-5">
            <a href="{{ route('user.home') }}" class="flex items-center gap-2 text-lg font-extrabold tracking-tight">
                <span class="h-3 w-3 rounded-full bg-red-600"></span> {{ config('app.name') }}
            </a>
        </div>

        <nav aria-label="Main" class="flex gap-1 overflow-x-auto px-3 pb-3 lg:flex-1 lg:flex-col lg:pt-4">
            @foreach ($links as $routeName => $link)
                <a href="{{ route($routeName) }}" @if (request()->routeIs($routeName)) aria-current="page" @endif
                   class="flex shrink-0 items-center gap-3 rounded-xl px-4 py-2.5 text-sm font-semibold transition {{ request()->routeIs($routeName) ? 'bg-red-600 text-white' : 'text-white/60 hover:bg-white/10 hover:text-white' }}">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $link[1] }}"/></svg>
                    {{ $link[0] }}
                </a>
            @endforeach
        </nav>

        <div class="border-t border-white/10 p-4">
            <div class="flex items-center gap-3">
                <span aria-hidden="true" class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-white text-sm font-extrabold text-black">{{ strtoupper(mb_substr($me->first_name, 0, 1) . mb_substr($me->last_name ?? '', 0, 1)) }}</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-bold">{{ trim($me->first_name . ' ' . $me->last_name) }}</p>
                    <p class="truncate text-xs text-white/50">{{ $me->email }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" aria-label="Log out" title="Log out" class="grid h-9 w-9 place-items-center rounded-lg text-white/60 transition hover:bg-red-600 hover:text-white">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 17l5-5-5-5M20 12H9M12 19H5V5h7"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <main class="p-4 sm:p-6 lg:ml-64 lg:p-8">
        @yield('content')
    </main>
</body>
</html>
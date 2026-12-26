@extends('layouts.user')

@section('title', 'Dashboard')

@section('content')
@php
    $now      = now();
    $greeting = $now->hour < 12 ? 'Good morning' : ($now->hour < 17 ? 'Good afternoon' : 'Good evening');
    $name     = trim($user->first_name . ' ' . $user->last_name);
    $initials = strtoupper(mb_substr($user->first_name, 0, 1) . mb_substr($user->last_name ?? '', 0, 1));
    $status   = $user->status instanceof \BackedEnum ? $user->status->value : $user->status;
    $profile  = $user->studentProfile;

    $tiles = [
        'Classes today' => $todayClasses->count(),
        'Semester'      => $profile?->semester,
        'Stream'        => $user->stream?->code,
        'Roll number'   => $profile?->roll_number,
    ];

    $details = [
        'Organisation' => $user->organisation?->name,
        'Stream'       => $user->stream?->name,
        'Last login'   => $user->last_login_at?->format('d M Y, h:i A') ?? 'Never',
    ];
@endphp

<header class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight">{{ $greeting }}, {{ $user->first_name }}</h1>
        <p class="mt-1 text-sm text-black/55">{{ $now->format('l, d F Y') }}</p>
    </div>
    <span class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 text-xs font-bold shadow-sm">
        <span class="h-2 w-2 rounded-full {{ $status === 'active' ? 'bg-emerald-500' : 'bg-black/30' }}"></span>
        {{ ucfirst($status) }}
    </span>
</header>

{{-- Summary tiles --}}
<div class="mt-6 grid grid-cols-2 gap-4 xl:grid-cols-4">
    @foreach ($tiles as $label => $value)
        <div class="rounded-2xl border p-5 {{ $loop->first ? 'border-red-600 bg-red-600 text-white' : 'border-black/10 bg-white' }}">
            <p class="text-xs font-semibold uppercase tracking-wider opacity-60">{{ $label }}</p>
            <p class="mt-2 truncate text-3xl font-extrabold tracking-tight">{{ $value ?? '—' }}</p>
        </div>
    @endforeach
</div>

<div class="mt-4 grid items-start gap-4 xl:grid-cols-3">
    {{-- Timetable --}}
    <section class="overflow-hidden rounded-2xl border border-black/10 bg-white xl:col-span-2">
        <h2 class="border-b border-black/10 px-5 py-4 font-extrabold">Today's timetable</h2>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-black/45">
                    <tr>
                        <th scope="col" class="px-5 py-3">Time</th>
                        <th scope="col" class="px-5 py-3">Subject</th>
                        <th scope="col" class="px-5 py-3">Teacher</th>
                        <th scope="col" class="px-5 py-3">Room</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-black/5">
                    @forelse ($todayClasses as $class)
                        <tr class="hover:bg-red-50/50">
                            <td class="whitespace-nowrap px-5 py-4 font-bold">{{ $class['start'] }} – {{ $class['end'] }}</td>
                            <td class="px-5 py-4 font-semibold">{{ $class['subject'] }}</td>
                            <td class="px-5 py-4 text-black/60">{{ $class['teacher'] }}</td>
                            <td class="px-5 py-4 text-black/60">{{ $class['room'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-16 text-center">
                                <p class="font-bold">No classes to show</p>
                                <p class="mt-1 text-black/55">Today's schedule will appear here.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Student card --}}
    <section class="rounded-2xl border border-black/10 bg-white p-5">
        <div class="flex items-center gap-4">
            <span aria-hidden="true" class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-black text-lg font-extrabold text-white">{{ $initials }}</span>
            <div class="min-w-0">
                <p class="truncate font-extrabold">{{ $name }}</p>
                <p class="truncate text-sm text-black/55">{{ $user->role?->name }}</p>
            </div>
        </div>

        <dl class="mt-4 divide-y divide-black/10 text-sm">
            @foreach ($details as $label => $value)
                <div class="flex justify-between gap-4 py-3">
                    <dt class="text-black/55">{{ $label }}</dt>
                    <dd class="text-right font-semibold">{{ $value ?? '—' }}</dd>
                </div>
            @endforeach
        </dl>

        <a href="{{ route('user.profile') }}" class="mt-2 block rounded-xl bg-black py-2.5 text-center text-sm font-bold text-white transition hover:bg-red-600">View full profile</a>
    </section>
</div>
@endsection
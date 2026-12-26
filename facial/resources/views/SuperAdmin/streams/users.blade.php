@extends('layouts.superAdmin')

@section('title', $stream->name . ' users')

@section('content')
@php
    $input = 'w-full rounded-xl border border-black/15 bg-white px-4 py-2.5 text-sm outline-none transition placeholder:text-black/35 focus:border-red-600 focus:ring-4 focus:ring-red-600/15';
    $hasFilters = ! empty(array_filter($filters ?? []));
    $pageBtn = 'rounded-xl border border-black/15 bg-white px-4 py-2 font-semibold transition hover:border-red-600 hover:text-red-600';
    $pageOff = 'rounded-xl border border-black/10 px-4 py-2 font-semibold text-black/30';
@endphp

<a href="{{ route('superadmin.streams.index') }}" class="text-sm font-semibold text-red-600 hover:underline">&larr; Back to streams</a>

<div class="mb-6 mt-3 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-3xl font-extrabold tracking-tight">{{ $stream->name }}</h1>
        <p class="mt-1 text-black/60">
            {{ $stream->code }} · {{ $stream->organisation?->name ?? '—' }} · manage the students in this stream.
        </p>
    </div>
    <p class="text-sm font-semibold text-black/50">
        {{ number_format($members->total()) }} {{ \Illuminate\Support\Str::plural('member', $members->total()) }}
    </p>
</div>

@if (session('success'))
    <div role="status" class="mb-4 rounded-xl border border-emerald-600/20 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div role="alert" class="mb-4 rounded-xl border border-red-600/20 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
        {{ $errors->first() }}
    </div>
@endif

{{-- Current members --}}
<h2 class="mb-3 text-lg font-extrabold tracking-tight">Current members</h2>
<div class="overflow-hidden rounded-2xl border border-black/10 bg-white">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-black/10 bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-black/50">
                <tr>
                    <th scope="col" class="px-5 py-3">Name</th>
                    <th scope="col" class="px-5 py-3">Email</th>
                    <th scope="col" class="px-5 py-3">Organisation</th>
                    <th scope="col" class="px-5 py-3">Joined</th>
                    <th scope="col" class="px-5 py-3 text-right"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-black/5">
                @forelse ($members as $member)
                    <tr class="transition hover:bg-red-50/50">
                        <td class="whitespace-nowrap px-5 py-3.5 font-bold">{{ $member->first_name }} {{ $member->last_name }}</td>
                        <td class="px-5 py-3.5 text-black/70">{{ $member->email }}</td>
                        <td class="whitespace-nowrap px-5 py-3.5">{{ $member->organisation?->name ?? '—' }}</td>
                        <td class="whitespace-nowrap px-5 py-3.5 text-black/60">{{ $member->created_at?->format('d M Y') ?? '—' }}</td>
                        <td class="whitespace-nowrap px-5 py-3.5 text-right">
                            <form method="POST"
                                  action="{{ route('superadmin.streams.users.destroy', [$stream->uuid, $member->uuid]) }}"
                                  onsubmit="return confirm('Remove this user from the stream?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm font-bold text-red-600 hover:underline">Remove</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-12 text-center">
                            <p class="font-bold">No users in this stream yet</p>
                            <p class="mt-1 text-black/55">Pick students below to add them.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($members->hasPages())
    <div class="mt-4 flex items-center justify-end gap-2 text-sm">
        @if ($members->onFirstPage())
            <span class="{{ $pageOff }}">Previous</span>
        @else
            <a href="{{ $members->previousPageUrl() }}" class="{{ $pageBtn }}">Previous</a>
        @endif
        <span class="px-1 text-black/55">Page {{ $members->currentPage() }} of {{ $members->lastPage() }}</span>
        @if ($members->hasMorePages())
            <a href="{{ $members->nextPageUrl() }}" class="{{ $pageBtn }}">Next</a>
        @else
            <span class="{{ $pageOff }}">Next</span>
        @endif
    </div>
@endif

{{-- Add users --}}
<h2 class="mb-3 mt-10 text-lg font-extrabold tracking-tight">Add users</h2>

<form method="GET" action="{{ route('superadmin.streams.users.index', $stream->uuid) }}"
      class="mb-4 flex flex-wrap items-center gap-3 rounded-2xl border border-black/10 bg-white p-4">
    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" aria-label="Search users"
           placeholder="Search name, email or employee ID"
           class="{{ $input }} min-w-[220px] flex-1">

    @if ($isSuperAdmin)
        <select name="organisation" aria-label="Organisation" class="{{ $input }} sm:w-auto">
            <option value="">All organisations</option>
            @foreach ($organisations as $org)
                <option value="{{ $org->uuid }}" @selected(($filters['organisation'] ?? '') === $org->uuid)>{{ $org->name }}</option>
            @endforeach
        </select>
    @endif

    <label class="flex items-center gap-2 text-sm font-semibold text-black/60">
        Joined from
        <input type="date" name="joined_from" value="{{ $filters['joined_from'] ?? '' }}" class="{{ $input }} sm:w-auto">
    </label>
    <label class="flex items-center gap-2 text-sm font-semibold text-black/60">
        to
        <input type="date" name="joined_to" value="{{ $filters['joined_to'] ?? '' }}" class="{{ $input }} sm:w-auto">
    </label>

    <button type="submit"
            class="rounded-xl bg-black px-5 py-2.5 text-sm font-bold text-white transition hover:bg-black/80 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-black/20 active:scale-[.99]">
        Filter
    </button>

    @if ($hasFilters)
        <a href="{{ route('superadmin.streams.users.index', $stream->uuid) }}" class="text-sm font-semibold text-red-600 hover:underline">Reset</a>
    @endif
</form>

<form method="POST" action="{{ route('superadmin.streams.users.store', $stream->uuid) }}">
    @csrf
    <div class="overflow-hidden rounded-2xl border border-black/10 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-black/10 bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-black/50">
                    <tr>
                        <th scope="col" class="w-12 px-5 py-3">
                            <input type="checkbox" id="select-all" aria-label="Select all on this page"
                                   class="h-4 w-4 rounded border-black/30 text-red-600 focus:ring-red-600/30">
                        </th>
                        <th scope="col" class="px-5 py-3">Name</th>
                        <th scope="col" class="px-5 py-3">Email</th>
                        <th scope="col" class="px-5 py-3">Organisation</th>
                        <th scope="col" class="px-5 py-3">Joined</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-black/5">
                    @forelse ($availableUsers as $u)
                        <tr class="transition hover:bg-red-50/50">
                            <td class="px-5 py-3.5">
                                <input type="checkbox" name="users[]" value="{{ $u->uuid }}" data-user-box
                                       aria-label="Select {{ $u->first_name }} {{ $u->last_name }}"
                                       @checked(in_array($u->uuid, old('users', [])))
                                       class="h-4 w-4 rounded border-black/30 text-red-600 focus:ring-red-600/30">
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 font-bold">{{ $u->first_name }} {{ $u->last_name }}</td>
                            <td class="px-5 py-3.5 text-black/70">{{ $u->email }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5">{{ $u->organisation?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-black/60">{{ $u->created_at?->format('d M Y') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center">
                                <p class="font-bold">No users available</p>
                                <p class="mt-1 text-black/55">Only students who are not in any stream appear here.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm">
        <button type="submit" @disabled($availableUsers->isEmpty())
                class="rounded-xl bg-red-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-red-600/25 transition hover:bg-red-700 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-red-600/30 active:scale-[.99] disabled:opacity-60">
            Add selected users
        </button>

        @if ($availableUsers->hasPages())
            <div class="flex items-center gap-2">
                @if ($availableUsers->onFirstPage())
                    <span class="{{ $pageOff }}">Previous</span>
                @else
                    <a href="{{ $availableUsers->previousPageUrl() }}" class="{{ $pageBtn }}">Previous</a>
                @endif
                <span class="px-1 text-black/55">Page {{ $availableUsers->currentPage() }} of {{ $availableUsers->lastPage() }}</span>
                @if ($availableUsers->hasMorePages())
                    <a href="{{ $availableUsers->nextPageUrl() }}" class="{{ $pageBtn }}">Next</a>
                @else
                    <span class="{{ $pageOff }}">Next</span>
                @endif
            </div>
        @endif
    </div>
</form>
@endsection

@push('scripts')
<script>
    document.getElementById('select-all')?.addEventListener('change', (e) => {
        document.querySelectorAll('[data-user-box]').forEach((box) => { box.checked = e.target.checked; });
    });
</script>
@endpush
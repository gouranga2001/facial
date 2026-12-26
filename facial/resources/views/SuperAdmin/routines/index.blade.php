@extends('layouts.superAdmin')

@section('title', 'Routines')

@section('content')
@php
    $input  = 'w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-red-600 focus:outline-none focus:ring-2 focus:ring-red-600/30';
    $label  = 'mb-1 block text-xs font-semibold text-gray-600';
    $btnPri = 'inline-flex items-center justify-center rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-red-700 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-red-600/40';
    $btnSec = 'inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-gray-300';
    $th     = 'whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500';
    $td     = 'px-4 py-3 text-sm text-gray-700';
@endphp

<div class="space-y-5 p-4 sm:p-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-gray-900">Routines</h1>
            <p class="text-sm text-gray-500">{{ $routines->total() }} total</p>
        </div>
        <button type="button" id="openCreateRoutine" class="{{ $btnPri }}">+ New routine</button>
    </div>

    {{-- Flash + errors --}}
    @if (session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc space-y-0.5 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Filters --}}
    <form method="GET" action="{{ route('superadmin.routines.index') }}"
          class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="{{ $label }}">Room</label>
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100"
                       class="{{ $input }}" placeholder="Search room…">
            </div>

            @if ($isSuperAdmin)
                <div>
                    <label class="{{ $label }}">Organisation</label>
                    <select name="organisation" class="{{ $input }}">
                        <option value="">All</option>
                        @foreach ($organisations as $org)
                            <option value="{{ $org->uuid }}" @selected(($filters['organisation'] ?? '') === $org->uuid)>
                                {{ $org->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label class="{{ $label }}">Stream</label>
                <select name="stream" class="{{ $input }}">
                    <option value="">All</option>
                    @foreach ($streams as $stream)
                        <option value="{{ $stream->uuid }}" @selected(($filters['stream'] ?? '') === $stream->uuid)>
                            {{ $stream->code }} — {{ $stream->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="{{ $label }}">Teacher</label>
                <select name="teacher" class="{{ $input }}">
                    <option value="">All</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->uuid }}" @selected(($filters['teacher'] ?? '') === $teacher->uuid)>
                            {{ $teacher->first_name }} {{ $teacher->last_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="{{ $label }}">Subject</label>
                <select name="subject" class="{{ $input }}">
                    <option value="">All</option>
                    @foreach ($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected((string) ($filters['subject'] ?? '') === (string) $subject->id)>
                            {{ $subject->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="{{ $label }}">Day</label>
                <select name="day" class="{{ $input }}">
                    <option value="">All</option>
                    @foreach ($days as $day)
                        <option value="{{ $day }}" @selected(($filters['day'] ?? '') === $day)>{{ ucfirst($day) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="{{ $label }}">Semester</label>
                <input type="number" name="semester" min="1" max="20" value="{{ $filters['semester'] ?? '' }}"
                       class="{{ $input }}">
            </div>

            <div>
                <label class="{{ $label }}">Status</label>
                <select name="status" class="{{ $input }}">
                    <option value="">All</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
                </select>
            </div>
        </div>

        <div class="mt-4 flex gap-2">
            <button class="{{ $btnPri }}">Filter</button>
            <a href="{{ route('superadmin.routines.index') }}" class="{{ $btnSec }}">Reset</a>
        </div>
    </form>

    {{-- Table --}}
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="{{ $th }}">Day</th>
                        <th class="{{ $th }}">Period</th>
                        <th class="{{ $th }}">Time</th>
                        <th class="{{ $th }}">Subject</th>
                        <th class="{{ $th }}">Teacher</th>
                        <th class="{{ $th }}">Stream</th>
                        <th class="{{ $th }}">Sem</th>
                        <th class="{{ $th }}">Room</th>
                        @if ($isSuperAdmin)<th class="{{ $th }}">Organisation</th>@endif
                        <th class="{{ $th }}">Status</th>
                        <th class="{{ $th }} text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($routines as $routine)
                        <tr class="hover:bg-gray-50">
                            <td class="{{ $td }}">{{ ucfirst($routine->day_of_week->value) }}</td>
                            <td class="{{ $td }}">{{ $routine->period_number }}</td>
                            <td class="{{ $td }} whitespace-nowrap">
                                {{ $routine->start_time->format('H:i') }}–{{ $routine->end_time->format('H:i') }}
                            </td>
                            <td class="{{ $td }}">{{ $routine->subject?->name ?? '—' }}</td>
                            <td class="{{ $td }}">
                                @if ($routine->teacher)
                                    {{ $routine->teacher->first_name }} {{ $routine->teacher->last_name }}
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="{{ $td }}">
                                @if ($routine->stream)
                                    <span class="rounded-md border border-gray-200 bg-gray-50 px-2 py-0.5 text-xs font-semibold text-gray-700">{{ $routine->stream->code }}</span>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="{{ $td }}">{{ $routine->semester }}</td>
                            <td class="{{ $td }}">{{ $routine->room ?? '—' }}</td>
                            @if ($isSuperAdmin)
                                <td class="{{ $td }}">{{ $routine->organisation?->name ?? '—' }}</td>
                            @endif
                            <td class="{{ $td }}">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $routine->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                    {{ $routine->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="{{ $td }} text-right">
                                <button type="button"
                                        class="js-open-routine rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-50"
                                        data-url="{{ route('superadmin.routines.show', $routine->id) }}">
                                    View / Edit
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isSuperAdmin ? 11 : 10 }}" class="px-4 py-12 text-center text-sm text-gray-500">
                                No routines found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($routines->hasPages())
            <div class="border-t border-gray-200 px-4 py-3">
                {{ $routines->links() }}
            </div>
        @endif
    </div>
</div>

{{-- Create modal (native <dialog>) --}}
<dialog id="createRoutineModal"
        class="m-auto w-full max-w-2xl rounded-2xl p-0 shadow-2xl backdrop:bg-black/50">
    <form method="POST" action="{{ route('superadmin.routines.store') }}" class="flex max-h-[90vh] flex-col">
        @csrf
        <input type="hidden" name="_form" value="create">

        <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
            <h2 class="text-base font-bold text-gray-900">New routine</h2>
            <button type="button" data-modal-close aria-label="Close"
                    class="rounded-lg p-1.5 text-gray-500 hover:bg-gray-100 hover:text-gray-800">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div class="overflow-y-auto px-5 py-5">
            @include('SuperAdmin.routines.fields', [
                'days'             => $days,
                'subjects'         => $subjects,
                'teachers'         => $teachers,
                'streams'          => $streams,
                'isSuperAdmin'     => $isSuperAdmin,
                'organisations'    => $organisations,
                'showOrganisation' => true,
                'useOld'           => old('_form') === 'create',
            ])
        </div>

        <div class="flex justify-end gap-2 border-t border-gray-200 px-5 py-4">
            <button type="button" data-modal-close class="{{ $btnSec }}">Cancel</button>
            <button type="submit" class="{{ $btnPri }}">Create routine</button>
        </div>
    </form>
</dialog>


{{-- Drawer --}}
<div id="routineScrim" class="fixed inset-0 z-[45] hidden bg-black/40"></div>

<aside
    id="routineDrawer"
    aria-hidden="true"
    class="fixed inset-y-0 right-0 z-50
           flex w-[620px] max-w-full
           translate-x-full flex-col
           overflow-hidden bg-white shadow-2xl
           transition-transform duration-200
           motion-reduce:transition-none"
>
    <div id="routineDrawerContent" class="flex min-h-0 flex-1 flex-col">
        <div class="p-6 text-center text-sm text-gray-500">
            Loading…
        </div>
    </div>
</aside>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const drawerEl   = document.getElementById('routineDrawer');
    const drawerBody = document.getElementById('routineDrawerContent');
    const scrim      = document.getElementById('routineScrim');
    const createModal = document.getElementById('createRoutineModal');

    // Escape any ancestor transform/contain in layouts.superAdmin
    document.body.append(scrim, drawerEl);

    // ---- Drawer ----
    function showDrawer() {
        scrim.classList.remove('hidden');
        drawerEl.classList.remove('translate-x-full');
        drawerEl.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
    }
    function hideDrawer() {
        scrim.classList.add('hidden');
        drawerEl.classList.add('translate-x-full');
        drawerEl.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
    }


    async function openRoutine(url) {
        drawerBody.innerHTML = '<div class="p-6 text-center text-sm text-gray-500">Loading…</div>';
        showDrawer();

        try {
            const res = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                credentials: 'same-origin',
            });
            if (!res.ok) throw new Error(res.status);
            drawerBody.innerHTML = await res.text();
        } catch (e) {
            drawerBody.innerHTML = '<div class="p-6 text-sm text-red-600">Could not load this routine.</div>';
        }
    }

    document.querySelectorAll('.js-open-routine').forEach(function (btn) {
        btn.addEventListener('click', function () { openRoutine(btn.dataset.url); });
    });

    scrim.addEventListener('click', hideDrawer);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') hideDrawer(); });

    // Close buttons inside the AJAX-loaded drawer content
    drawerEl.addEventListener('click', function (e) {
        if (e.target.closest('[data-drawer-close], [data-bs-dismiss="offcanvas"]')) hideDrawer();
    });

    @if ($openRoutine)
        openRoutine(@json(route('superadmin.routines.show', $openRoutine)));
    @endif

    // ---- Create modal ----
    document.getElementById('openCreateRoutine').addEventListener('click', function () {
        createModal.showModal();
    });
    createModal.querySelectorAll('[data-modal-close]').forEach(function (b) {
        b.addEventListener('click', function () { createModal.close(); });
    });
    createModal.addEventListener('click', function (e) {
        if (e.target === createModal) createModal.close(); // backdrop click
    });

    // ---- Organisation -> subject / teacher / stream cascade (create modal, super admin) ----
    const orgSelect = createModal.querySelector('[data-org-source]');

    if (orgSelect) {
        const targets = createModal.querySelectorAll('[data-org-target]');

        function applyOrgFilter(resetValues) {
            const orgId = orgSelect.selectedOptions[0]?.dataset.id || '';

            targets.forEach(function (select) {
                Array.from(select.options).forEach(function (opt) {
                    if (!opt.dataset.org) return; // placeholder options
                    const match = orgId !== '' && opt.dataset.org === orgId;
                    opt.hidden   = !match;
                    opt.disabled = !match;
                });
                if (resetValues) select.value = '';
            });
        }

        orgSelect.addEventListener('change', function () { applyOrgFilter(true); });
        applyOrgFilter(false);
    }

    // ---- Re-open the create modal when it failed validation ----
    @if ($errors->any() && old('_form') === 'create')
        createModal.showModal();
    @endif
});
</script>
@endsection
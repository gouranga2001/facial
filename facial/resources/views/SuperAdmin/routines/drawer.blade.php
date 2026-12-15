
{{-- AJAX fragment injected into #routineDrawer --}}

<div class="flex min-h-0 flex-1 flex-col bg-white">

    {{-- Header --}}
    <div class="flex shrink-0 items-start justify-between border-b border-gray-200 px-5 py-4">
        <div>
            <h5 class="text-lg font-semibold text-gray-900">
                {{ $routine->subject?->name ?? 'Routine' }}
            </h5>

            <p class="mt-1 text-sm text-gray-500">
                {{ ucfirst($routine->day_of_week->value) }} · Period {{ $routine->period_number }}
                · {{ $routine->start_time->format('H:i') }}–{{ $routine->end_time->format('H:i') }}
            </p>
        </div>

        <button
            type="button"
            data-bs-dismiss="offcanvas"
            aria-label="Close"
            class="rounded-md p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700"
        >
            <span class="text-xl leading-none">&times;</span>
        </button>
    </div>

    {{-- Scrollable content --}}
        {{-- Scrollable content --}}
    <div class="min-h-0 flex-1 overflow-y-auto p-5">


        <dl class="mb-6 grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
            @if ($isSuperAdmin)
                <dt class="text-gray-500">Organisation</dt>
                <dd class="font-medium text-gray-900">
                    {{ $routine->organisation?->name ?? '—' }}
                </dd>
            @endif

            <dt class="text-gray-500">Status</dt>
            <dd>
                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium
                    {{ $routine->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                    {{ $routine->is_active ? 'Active' : 'Inactive' }}
                </span>
            </dd>

            <dt class="text-gray-500">Created</dt>
            <dd class="text-gray-900">{{ $routine->created_at?->format('d M Y, H:i') }}</dd>

            <dt class="text-gray-500">Updated</dt>
            <dd class="text-gray-900">{{ $routine->updated_at?->format('d M Y, H:i') }}</dd>
        </dl>

        <form
            id="routineEditForm"
            method="POST"
            action="{{ route('superadmin.routines.update', $routine->id) }}"
        >
            @csrf
            @method('PUT')
            <input type="hidden" name="_form" value="edit">

            @include('SuperAdmin.routines.fields', [
                'routine'      => $routine,
                'days'         => $days,
                'subjects'     => $subjects,
                'teachers'     => $teachers,
                'streams'      => $streams,
                'isSuperAdmin' => $isSuperAdmin,
            ])
        </form>
    </div>

    {{-- Footer --}}
    <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-gray-200 bg-white p-4">
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('superadmin.routines.toggle', $routine->id) }}">
                @csrf
                @method('PATCH')

                <button type="submit"
                    class="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    {{ $routine->is_active ? 'Deactivate' : 'Activate' }}
                </button>
            </form>

            <form method="POST"
                action="{{ route('superadmin.routines.destroy', $routine->id) }}"
                onsubmit="return confirm('Delete this routine? This cannot be undone.');">
                @csrf
                @method('DELETE')

                <button type="submit"
                    class="rounded-md border border-red-200 px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50">
                    Delete
                </button>
            </form>
        </div>

        <div class="flex gap-2">
            <button type="button" data-bs-dismiss="offcanvas"
                class="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Cancel
            </button>

            <button type="submit" form="routineEditForm"
                class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                Save changes
            </button>
        </div>
    </div>

</div>

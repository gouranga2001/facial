@php
    $input = 'w-full rounded-xl border border-black/15 bg-white px-4 py-2.5 text-sm outline-none transition placeholder:text-black/35 focus:border-red-600 focus:ring-4 focus:ring-red-600/15';
@endphp

@if ($subject->trashed())
    <div id="subject-trashed-panel" class="space-y-4">
        <div class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-600/20">
            This subject was deleted {{ $subject->deleted_at->format('d M Y, H:i') }}.
        </div>

        <dl class="space-y-3 text-sm">
            <div class="rounded-xl bg-black/[0.03] px-4 py-3">
                <dt class="text-xs font-semibold uppercase tracking-wide text-black/50">Organisation</dt>
                <dd class="mt-0.5 font-medium">{{ $subject->organisation->name ?? '—' }}</dd>
            </div>
            <div class="rounded-xl bg-black/[0.03] px-4 py-3">
                <dt class="text-xs font-semibold uppercase tracking-wide text-black/50">Code</dt>
                <dd class="mt-0.5 font-mono">{{ $subject->code ?? '—' }}</dd>
            </div>
            <div class="rounded-xl bg-black/[0.03] px-4 py-3">
                <dt class="text-xs font-semibold uppercase tracking-wide text-black/50">Name</dt>
                <dd class="mt-0.5 font-medium">{{ $subject->name }}</dd>
            </div>
        </dl>

        <div data-error class="hidden rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-600/20"></div>

        <div class="flex items-center justify-between pt-2">
            <button type="button" data-force="{{ route('superadmin.subjects.force', $subject->id) }}"
                    class="rounded-xl border border-red-600/30 px-5 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-50">Delete permanently</button>
            <button type="button" data-restore="{{ route('superadmin.subjects.restore', $subject->id) }}"
                    class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">Restore</button>
        </div>
    </div>
@else
    <form id="subject-edit-form" data-action="{{ route('superadmin.subjects.update', $subject->id) }}" class="space-y-4">
        <div class="rounded-xl bg-black/[0.03] px-4 py-3">
            <div class="text-xs font-semibold uppercase tracking-wide text-black/50">Organisation</div>
            <div class="mt-0.5 font-medium">{{ $subject->organisation->name ?? '—' }}</div>
        </div>

        <div>
            <label class="mb-1.5 block text-sm font-semibold" for="edit-code">Code <span class="font-normal text-black/40">(optional)</span></label>
            <input id="edit-code" name="code" maxlength="50" value="{{ $subject->code }}" class="{{ $input }} uppercase">
        </div>

        <div>
            <label class="mb-1.5 block text-sm font-semibold" for="edit-name">Name</label>
            <input id="edit-name" name="name" maxlength="150" required value="{{ $subject->name }}" class="{{ $input }}">
        </div>

        <p class="text-xs text-black/45">
            Created {{ $subject->created_at?->format('d M Y, H:i') }} · Updated {{ $subject->updated_at?->format('d M Y, H:i') }}
        </p>

        <div data-error class="hidden rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-600/20"></div>

        <div class="flex items-center justify-between pt-2">
            <button type="button" data-delete="{{ route('superadmin.subjects.destroy', $subject->id) }}"
                    class="rounded-xl border border-red-600/30 px-5 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-50">Delete</button>
            <button type="submit" class="rounded-xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700">Save changes</button>
        </div>
    </form>
@endif
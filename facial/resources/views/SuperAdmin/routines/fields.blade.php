{{--
    Shared routine form fields (Tailwind).
    Save as: resources/views/SuperAdmin/routines/fields.blade.php

    Expected variables:
      $days, $subjects, $teachers, $streams, $organisations
      $isSuperAdmin, $showOrganisation, $useOld
      $routine (optional) - existing model when editing
--}}
@php
    $routine = $routine ?? null;
    $useOld  = $useOld ?? false;

    $input = 'w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-red-600 focus:outline-none focus:ring-2 focus:ring-red-600/30';
    $label = 'mb-1 block text-xs font-semibold text-gray-600';
    $req   = '<span class="text-red-600">*</span>';

    // Value helper: old input (after failed validation) > model value > default
    $val = function (string $key, $default = null) use ($useOld, $routine) {
        if ($useOld) {
            return old($key, $default);
        }
        return $routine ? ($routine->{$key} ?? $default) : $default;
    };

    $curDay    = $useOld ? old('day_of_week') : ($routine?->day_of_week?->value ?? null);
    $curStart  = $useOld ? old('start_time') : $routine?->start_time?->format('H:i');
    $curEnd    = $useOld ? old('end_time')   : $routine?->end_time?->format('H:i');
    $curActive = $useOld ? (bool) old('is_active', true) : ($routine ? (bool) $routine->is_active : true);
    $activeId  = 'routine_is_active_' . ($routine?->id ?? 'new');
@endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-6">

    @if (($isSuperAdmin ?? false) && ($showOrganisation ?? false))
        <div class="sm:col-span-6">
            <label class="{{ $label }}">Organisation {!! $req !!}</label>
            <select name="organisation" class="{{ $input }}" data-org-source required>
                <option value="">Select organisation…</option>
                @foreach ($organisations as $org)
                    <option value="{{ $org->uuid }}" data-id="{{ $org->id }}"
                        @selected((string) $val('organisation', $routine?->organisation?->uuid) === (string) $org->uuid)>
                        {{ $org->name }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="sm:col-span-3">
        <label class="{{ $label }}">Subject {!! $req !!}</label>
        {{-- Subject --}}
        <select name="subject" class="{{ $input }}" data-org-target required>
            <option value="">Select subject…</option>
            @foreach ($subjects as $subject)
                <option value="{{ $subject->id }}" data-org="{{ $subject->organisation_id ?? '' }}"
                    @selected((string) $val('subject') === (string) $subject->id)>
                    {{ $subject->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="sm:col-span-3">
        <label class="{{ $label }}">Teacher {!! $req !!}</label>
        {{-- Teacher --}}
        <select name="teacher" class="{{ $input }}" data-org-target>
            <option value="">Select teacher…</option>
            @foreach ($teachers as $teacher)
                <option value="{{ $teacher->uuid }}" data-org="{{ $teacher->organisation_id ?? '' }}"
                    @selected((string) $val('teacher', $routine?->teacher?->uuid) === (string) $teacher->uuid)>
                    {{ $teacher->first_name }} {{ $teacher->last_name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="sm:col-span-3">
        <label class="{{ $label }}">Stream {!! $req !!}</label>
        {{-- Stream --}}
        <select name="stream" class="{{ $input }}" data-org-target>
            <option value="">Select stream…</option>
            @foreach ($streams as $stream)
                <option value="{{ $stream->uuid }}" data-org="{{ $stream->organisation_id ?? '' }}"
                    @selected((string) $val('stream', $routine?->stream?->uuid) === (string) $stream->uuid)>
                    {{ $stream->code }} — {{ $stream->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="sm:col-span-1">
        <label class="{{ $label }}">Semester {!! $req !!}</label>
        <input type="number" name="semester" min="1" max="20" class="{{ $input }}"
               value="{{ $val('semester') }}" required>
    </div>

    <div class="sm:col-span-2">
        <label class="{{ $label }}">Room</label>
        <input type="text" name="room" maxlength="100" class="{{ $input }}"
               value="{{ $val('room') }}">
    </div>

    <div class="sm:col-span-3">
        <label class="{{ $label }}">Day {!! $req !!}</label>
        <select name="day_of_week" class="{{ $input }}" required>
            <option value="">Select day…</option>
            @foreach ($days as $day)
                <option value="{{ $day }}" @selected($curDay === $day)>{{ ucfirst($day) }}</option>
            @endforeach
        </select>
    </div>

    <div class="sm:col-span-1">
        <label class="{{ $label }}">Period {!! $req !!}</label>
        <input type="number" name="period_number" min="1" max="20" class="{{ $input }}"
               value="{{ $val('period_number') }}" required>
    </div>

    <div class="sm:col-span-1">
        <label class="{{ $label }}">Start {!! $req !!}</label>
        <input type="time" name="start_time" class="{{ $input }}" value="{{ $curStart }}" required>
    </div>

    <div class="sm:col-span-1">
        <label class="{{ $label }}">End {!! $req !!}</label>
        <input type="time" name="end_time" class="{{ $input }}" value="{{ $curEnd }}" required>
    </div>

    <div class="sm:col-span-6">
        <input type="hidden" name="is_active" value="0">
        <label for="{{ $activeId }}" class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-700">
            <input type="checkbox" name="is_active" value="1" id="{{ $activeId }}" @checked($curActive)
                   class="h-4 w-4 rounded border-gray-300 text-red-600 focus:ring-red-600/40">
            Active
        </label>
    </div>
</div>
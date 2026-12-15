<?php

namespace App\Http\Controllers\SuperAdmin\v1;

use App\Enums\DayOfWeek;
use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Models\Routine;
use App\Models\Stream;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RoutineController extends Controller
{
    /** Adjust to the real id of the teacher role in your roles table. */
    private const TEACHER_ROLE_ID = 2;

    /**
     * GET admin/routines
     * Filters: q (room), organisation (super admin only), stream, teacher,
     *          subject, day, semester, status (active|inactive).
     */
    public function listRoutine(Request $request): View
    {
        $actor        = $request->user();
        $isSuperAdmin = $actor->hasRole('super_admin');

        $days = array_column(DayOfWeek::cases(), 'value');

        $filters = $request->validate([
            'q'            => ['nullable', 'string', 'max:100'],
            'organisation' => ['nullable', 'uuid', 'exists:organisations,uuid'],
            'stream'       => ['nullable', 'uuid', 'exists:streams,uuid'],
            'teacher'      => ['nullable', 'uuid', 'exists:users,uuid'],
            'subject'      => ['nullable', 'integer', 'exists:subjects,id'],
            'day'          => ['nullable', Rule::in($days)],
            'semester'     => ['nullable', 'integer', 'between:1,20'],
            'status'       => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $routines = $this->scoped($request)
            ->with([
                'organisation:id,uuid,name',
                'subject:id,name',
                'stream:id,uuid,code,name',
                'teacher:id,uuid,first_name,last_name',
            ])
            ->when($isSuperAdmin && ! empty($filters['organisation']), fn ($q) => $q
                ->whereHas('organisation', fn ($o) => $o->where('uuid', $filters['organisation'])))
            ->when(! empty($filters['stream']), fn ($q) => $q
                ->whereHas('stream', fn ($s) => $s->where('uuid', $filters['stream'])))
            ->when(! empty($filters['teacher']), fn ($q) => $q
                ->whereHas('teacher', fn ($t) => $t->where('uuid', $filters['teacher'])))
            ->when(! empty($filters['subject']), fn ($q) => $q->where('subject_id', $filters['subject']))
            ->when(! empty($filters['day']), fn ($q) => $q->where('day_of_week', $filters['day']))
            ->when(! empty($filters['semester']), fn ($q) => $q->where('semester', $filters['semester']))
            ->when(! empty($filters['status']), fn ($q) => $q
                ->where('is_active', $filters['status'] === 'active'))
            ->when(! empty($filters['q']), function ($q) use ($filters) {
                $term = '%' . addcslashes($filters['q'], '%_\\') . '%';

                $q->where('room', 'like', $term);
            })
            ->orderByRaw("FIELD(day_of_week, 'mon','tue','wed','thu','fri','sat','sun')")
            ->orderBy('period_number')
            ->paginate(15)
            ->appends(array_filter($filters));

        return view('SuperAdmin.routines.index', [
            'routines'      => $routines,
            'filters'       => $filters,
            'days'          => $days,
            'isSuperAdmin'  => $isSuperAdmin,
            'openRoutine'   => $request->integer('routine') ?: null,
            'organisations' => $isSuperAdmin
                ? Organisation::query()->orderBy('name')->get(['id', 'uuid', 'name'])
                : collect(),
        ] + $this->formOptions($request));
    }

    /**
     * GET admin/routines/{id}
     * Single routine detail. Other organisations' routines return 404 for non-super-admins.
     */
    public function getRoutine(Request $request, int $id): View|RedirectResponse
    {
        // Opened directly in the browser? Show the list with this routine's drawer open.
        if (! $request->ajax()) {
            return redirect()->route('superadmin.routines.index', ['routine' => $id]);
        }

        $routine = $this->scoped($request)
            ->with([
                'organisation:id,uuid,name',
                'subject:id,name',
                'stream:id,uuid,code,name',
                'teacher:id,uuid,first_name,last_name',
            ])
            ->findOrFail($id);

        return view('SuperAdmin.routines.drawer', [
            'routine'      => $routine,
            'days'         => array_column(DayOfWeek::cases(), 'value'),
            'isSuperAdmin' => $request->user()->hasRole('super_admin'),
        ] + $this->formOptions($request, $routine->organisation_id));
    }

    /** POST admin/routines */
    public function createRoutine(Request $request): JsonResponse|RedirectResponse
    {
        $actor        = $request->user();
        $isSuperAdmin = $actor->hasRole('super_admin');

        $data = $request->validate([
            'organisation'  => [Rule::requiredIf($isSuperAdmin), 'nullable', 'uuid', 'exists:organisations,uuid'],
            'subject'       => ['required', 'integer', 'exists:subjects,id'],
            'teacher'       => ['nullable', 'uuid', 'exists:users,uuid'],
            'stream'        => ['nullable', 'uuid', 'exists:streams,uuid'],
            'semester'      => ['required', 'integer', 'between:1,20'],
            'day_of_week'   => ['required', Rule::in(array_column(DayOfWeek::cases(), 'value'))],
            'period_number' => ['required', 'integer', 'between:1,255'],
            'start_time'    => ['required', 'date_format:H:i'],
            'end_time'      => ['required', 'date_format:H:i', 'after:start_time'],
            'room'          => ['nullable', 'string', 'max:50'],
            'is_active'     => ['sometimes', 'boolean'],
        ]);

        // Never trust an organisation from a non-super-admin; use their own.
        $organisationId = $isSuperAdmin
            ? Organisation::query()->where('uuid', $data['organisation'])->value('id')
            : $actor->organisation_id;

        try {
            $refs = $this->resolveReferences($organisationId, $data);
        } catch (ValidationException $e) {
            return $this->fail($request, collect($e->errors())->flatten()->first());
        }

        if ($message = $this->findConflict($organisationId, $data, $refs)) {
            return $this->fail($request, $message);
        }

        $routine = Routine::create([
            'organisation_id' => $organisationId,
            'subject_id'      => $refs['subject_id'],
            'teacher_id'      => $refs['teacher_id'],
            'stream_id'       => $refs['stream_id'],
            'semester'        => $data['semester'],
            'day_of_week'     => $data['day_of_week'],
            'period_number'   => $data['period_number'],
            'start_time'      => $data['start_time'] . ':00',
            'end_time'        => $data['end_time'] . ':00',
            'room'            => $data['room'] ?? null,
            'is_active'       => $data['is_active'] ?? true,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Routine created.', 'id' => $routine->id], 201);
        }

        return redirect()->route('superadmin.routines.index')->with('success', 'Routine created.');
    }

    /** PUT/PATCH admin/routines/{id}. The owning organisation is not editable. */
    public function updateRoutine(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $routine = $this->scoped($request)->findOrFail($id);

        $data = $request->validate([
            'subject'       => ['required', 'integer', 'exists:subjects,id'],
            'teacher'       => ['nullable', 'uuid', 'exists:users,uuid'],
            'stream'        => ['nullable', 'uuid', 'exists:streams,uuid'],
            'semester'      => ['required', 'integer', 'between:1,20'],
            'day_of_week'   => ['required', Rule::in(array_column(DayOfWeek::cases(), 'value'))],
            'period_number' => ['required', 'integer', 'between:1,255'],
            'start_time'    => ['required', 'date_format:H:i'],
            'end_time'      => ['required', 'date_format:H:i', 'after:start_time'],
            'room'          => ['nullable', 'string', 'max:50'],
            'is_active'     => ['required', 'boolean'],
        ]);

        try {
            $refs = $this->resolveReferences($routine->organisation_id, $data);
        } catch (ValidationException $e) {
            return $this->fail($request, collect($e->errors())->flatten()->first());
        }

        if ($message = $this->findConflict($routine->organisation_id, $data, $refs, $routine->id)) {
            return $this->fail($request, $message);
        }

        $routine->update([
            'subject_id'    => $refs['subject_id'],
            'teacher_id'    => $refs['teacher_id'],
            'stream_id'     => $refs['stream_id'],
            'semester'      => $data['semester'],
            'day_of_week'   => $data['day_of_week'],
            'period_number' => $data['period_number'],
            'start_time'    => $data['start_time'] . ':00',
            'end_time'      => $data['end_time'] . ':00',
            'room'          => $data['room'] ?? null,
            'is_active'     => $data['is_active'],
        ]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Routine updated.']);
        }

        return redirect()->route('superadmin.routines.index')->with('success', 'Routine updated.');
    }

    /** PATCH admin/routines/{id}/toggle. Flips is_active. */
    public function toggleRoutine(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $routine = $this->scoped($request)->findOrFail($id);

        // Re-activating could collide with another active routine.
        if (! $routine->is_active) {
            $data = [
                'semester'    => $routine->semester,
                'day_of_week' => $routine->day_of_week->value,
                'period_number' => $routine->period_number,
                'start_time'  => substr((string) $routine->start_time->format('H:i:s'), 0, 5),
                'end_time'    => substr((string) $routine->end_time->format('H:i:s'), 0, 5),
                'room'        => $routine->room,
            ];
            $refs = [
                'subject_id' => $routine->subject_id,
                'teacher_id' => $routine->teacher_id,
                'stream_id'  => $routine->stream_id,
            ];

            if ($message = $this->findConflict($routine->organisation_id, $data, $refs, $routine->id)) {
                return $this->fail($request, $message);
            }
        }

        $routine->is_active = ! $routine->is_active;
        $routine->save();

        $message = $routine->is_active ? 'Routine activated.' : 'Routine deactivated.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'is_active' => $routine->is_active]);
        }

        return back()->with('success', $message);
    }

    /** DELETE admin/routines/{id}. */
    public function deleteRoutine(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $routine = $this->scoped($request)->findOrFail($id);

        try {
            $routine->delete();
        } catch (QueryException $e) {
            return $this->fail($request, 'This routine is still referenced by other records (e.g. attendance) and cannot be deleted. Set it to inactive instead.');
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Routine deleted.']);
        }

        return redirect()->route('superadmin.routines.index')->with('success', 'Routine deleted.');
    }

    /**
     * Turn the submitted uuids into ids, making sure each one belongs to the
     * routine's organisation (and the teacher actually has the teacher role).
     *
     * @return array{subject_id:int, teacher_id:?int, stream_id:?int}
     */
    private function resolveReferences(int $organisationId, array $data): array
    {
        $subjectId = Subject::query()
            ->where('organisation_id', $organisationId)
            ->where('id', $data['subject'])
            ->value('id');

        if (! $subjectId) {
            throw ValidationException::withMessages(['subject' => 'The selected subject does not belong to this organisation.']);
        }

        $teacherId = null;
        if (! empty($data['teacher'])) {
            $teacherId = User::query()
                ->where('organisation_id', $organisationId)
                ->where('role_id', self::TEACHER_ROLE_ID)
                ->where('uuid', $data['teacher'])
                ->value('id');

            if (! $teacherId) {
                throw ValidationException::withMessages(['teacher' => 'The selected teacher was not found in this organisation.']);
            }
        }

        $streamId = null;
        if (! empty($data['stream'])) {
            $streamId = Stream::query()
                ->where('organisation_id', $organisationId)
                ->where('uuid', $data['stream'])
                ->value('id');

            if (! $streamId) {
                throw ValidationException::withMessages(['stream' => 'The selected stream does not belong to this organisation.']);
            }
        }

        return [
            'subject_id' => $subjectId,
            'teacher_id' => $teacherId,
            'stream_id'  => $streamId,
        ];
    }

    /**
     * Returns an error message if this slot clashes with an existing active routine
     * in the same organisation / semester / day, otherwise null.
     *   - same stream + same period number
     *   - same stream with overlapping times
     *   - same teacher with overlapping times
     *   - same room with overlapping times
     */
    private function findConflict(int $organisationId, array $data, array $refs, ?int $ignoreId = null): ?string
    {
        $start = strlen($data['start_time']) === 5 ? $data['start_time'] . ':00' : $data['start_time'];
        $end   = strlen($data['end_time']) === 5 ? $data['end_time'] . ':00' : $data['end_time'];

        $base = fn (): Builder => Routine::query()
            ->where('organisation_id', $organisationId)
            ->where('semester', $data['semester'])
            ->where('day_of_week', $data['day_of_week'])
            ->where('is_active', true)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId));

        $overlap = fn (Builder $q): Builder => $q
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start);

        if ($refs['stream_id']) {
            if ($base()->where('stream_id', $refs['stream_id'])->where('period_number', $data['period_number'])->exists()) {
                return 'This stream already has a routine for that period on this day.';
            }

            if ($overlap($base()->where('stream_id', $refs['stream_id']))->exists()) {
                return 'This stream already has a class that overlaps this time.';
            }
        }

        if ($refs['teacher_id'] && $overlap($base()->where('teacher_id', $refs['teacher_id']))->exists()) {
            return 'This teacher is already assigned to another class at this time.';
        }

        if (! empty($data['room']) && $overlap($base()->where('room', $data['room']))->exists()) {
            return 'This room is already booked at this time.';
        }

        return null;
    }

    /** Super admin reaches every routine; anyone else only their own organisation's. */
    private function scoped(Request $request): Builder
    {
        $actor = $request->user();

        return Routine::query()->when(
            ! $actor->hasRole('super_admin'),
            fn ($q) => $q->where('organisation_id', $actor->organisation_id)
        );
    }

    /**
     * Subjects, teachers and streams for the dropdowns.
     * Non-super-admins only get their own organisation's; a super admin gets all
     * (the views narrow them with the organisation select), unless $organisationId is given.
     */
    private function formOptions(Request $request, ?int $organisationId = null): array
    {
        $actor = $request->user();
        $orgId = $organisationId ?? ($actor->hasRole('super_admin') ? null : $actor->organisation_id);

        $inOrg = fn (Builder $q): Builder => $q
            ->when($orgId, fn ($w) => $w->where('organisation_id', $orgId));

        return [
            'subjects' => $inOrg(Subject::query())
                ->orderBy('name')
                ->get(['id', 'organisation_id', 'name']),
            'teachers' => $inOrg(User::query()->where('role_id', self::TEACHER_ROLE_ID))
                ->orderBy('first_name')->orderBy('last_name')
                ->get(['uuid', 'organisation_id', 'first_name', 'last_name']),
            'streams'  => $inOrg(Stream::query())
                ->orderBy('name')
                ->get(['uuid', 'organisation_id', 'code', 'name']),
        ];
    }

    private function fail(Request $request, string $message): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message], 422)
            : back()->withErrors(['routine' => $message])->withInput();
    }
}
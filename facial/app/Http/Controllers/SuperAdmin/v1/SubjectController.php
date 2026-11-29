<?php

namespace App\Http\Controllers\SuperAdmin\v1;

use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function listSubject(Request $request): View
    {
        $isSuperAdmin = $request->user()->hasRole('super_admin');

        $filters = $request->validate([
            'q'            => ['nullable', 'string', 'max:100'],
            'organisation' => ['nullable', 'uuid', 'exists:organisations,uuid'],
            'trashed'      => ['nullable', Rule::in(['only'])],
        ]);

        $subjects = $this->scoped($request)
            ->with('organisation:id,uuid,name')
            ->when(($filters['trashed'] ?? null) === 'only', fn ($q) => $q->onlyTrashed())
            ->when($isSuperAdmin && ! empty($filters['organisation']), fn ($q) => $q
                ->whereHas('organisation', fn ($o) => $o->where('uuid', $filters['organisation'])))
            ->when(! empty($filters['q']), function ($q) use ($filters) {
                $term = '%' . addcslashes($filters['q'], '%_\\') . '%';

                $q->where(fn ($w) => $w
                    ->where('code', 'like', $term)
                    ->orWhere('name', 'like', $term));
            })
            ->orderBy('name')
            ->paginate(15)
            ->appends(array_filter($filters));

        return view('SuperAdmin.subjects.index', [
            'subjects'      => $subjects,
            'filters'       => $filters,
            'isSuperAdmin'  => $isSuperAdmin,
            'organisations' => $isSuperAdmin
                ? Organisation::query()->orderBy('name')->get(['uuid', 'name'])
                : collect(),
        ]);
    }

    /** GET admin/subjects/{id} - drawer partial. Other organisations' subjects return 404 for non-super-admins. */
    public function getSubject(Request $request, int $id): View|RedirectResponse
    {
        if (! $request->ajax()) {
            return redirect()->route('superadmin.subjects.index', ['subject' => $id]);
        }

        $subject = $this->scoped($request)
            ->withTrashed()
            ->with('organisation:id,uuid,name')
            ->whereKey($id)
            ->firstOrFail();

        return view('SuperAdmin.subjects.drawer', [
            'subject'      => $subject,
            'isSuperAdmin' => $request->user()->hasRole('super_admin'),
        ]);
    }

    /** POST admin/subjects */
    public function createSubject(Request $request): JsonResponse|RedirectResponse
    {
        $actor        = $request->user();
        $isSuperAdmin = $actor->hasRole('super_admin');

        $request->merge(['code' => $this->normaliseCode($request->input('code'))]);

        $data = $request->validate([
            'organisation' => [Rule::requiredIf($isSuperAdmin), 'nullable', 'uuid', 'exists:organisations,uuid'],
            'code'         => ['nullable', 'string', 'max:50', 'regex:/^[A-Z0-9._-]+$/'],
            'name'         => ['required', 'string', 'max:150'],
        ]);

        // Never trust an organisation from a non-super-admin; use their own.
        $organisationId = $isSuperAdmin
            ? Organisation::query()->where('uuid', $data['organisation'])->value('id')
            : $actor->organisation_id;

        if ($this->codeTaken($organisationId, $data['code'] ?? null)) {
            return $this->fail($request, 'This organisation already has a subject with that code.');
        }

        $subject = Subject::create([
            'organisation_id' => $organisationId,
            'code'            => $data['code'] ?? null,
            'name'            => $data['name'],
        ]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Subject created.', 'id' => $subject->id], 201);
        }

        return redirect()->route('superadmin.subjects.index')->with('success', 'Subject created.');
    }

    /** PUT/PATCH admin/subjects/{id}. The owning organisation is not editable. */
    public function updateSubject(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $subject = $this->scoped($request)->whereKey($id)->firstOrFail();

        $request->merge(['code' => $this->normaliseCode($request->input('code'))]);

        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:50', 'regex:/^[A-Z0-9._-]+$/'],
            'name' => ['required', 'string', 'max:150'],
        ]);

        if ($this->codeTaken($subject->organisation_id, $data['code'] ?? null, $subject->id)) {
            return $this->fail($request, 'This organisation already has a subject with that code.');
        }

        $subject->update([
            'code' => $data['code'] ?? null,
            'name' => $data['name'],
        ]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Subject updated.']);
        }

        return redirect()->route('superadmin.subjects.index')->with('success', 'Subject updated.');
    }

    /** DELETE admin/subjects/{id}. Refused while other records reference it (FK violation). */
    public function deleteSubject(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $subject = $this->scoped($request)->whereKey($id)->firstOrFail();

        try {
            $subject->delete();
        } catch (QueryException $e) {
            return $this->fail($request, 'This subject is still referenced by other records and cannot be deleted.');
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Subject deleted.']);
        }

        return redirect()->route('superadmin.subjects.index')->with('success', 'Subject deleted.');
    }

    /** POST admin/subjects/{id}/restore - bring a soft-deleted subject back. */
    public function restoreSubject(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $subject = $this->scoped($request)->onlyTrashed()->whereKey($id)->firstOrFail();

        if ($this->codeTaken($subject->organisation_id, $subject->code, $subject->id)) {
            return $this->fail($request, 'Another subject now uses this code. Rename or delete it before restoring.');
        }

        $subject->restore();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Subject restored.']);
        }

        return redirect()->route('superadmin.subjects.index')->with('success', 'Subject restored.');
    }

    /** DELETE admin/subjects/{id}/force - permanent delete, only for already-trashed subjects. */
    public function forceDeleteSubject(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $subject = $this->scoped($request)->onlyTrashed()->whereKey($id)->firstOrFail();

        try {
            $subject->forceDelete();
        } catch (QueryException $e) {
            return $this->fail($request, 'This subject is still referenced by other records and cannot be permanently deleted.');
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Subject permanently deleted.']);
        }

        return redirect()->route('superadmin.subjects.index', ['trashed' => 'only'])->with('success', 'Subject permanently deleted.');
    }

    /** Super admin reaches every subject; anyone else only their own organisation's. */
    private function scoped(Request $request): Builder
    {
        $actor = $request->user();

        return Subject::query()->when(
            ! $actor->hasRole('super_admin'),
            fn ($q) => $q->where('organisation_id', $actor->organisation_id)
        );
    }

    private function normaliseCode(mixed $code): ?string
    {
        $code = strtoupper(trim((string) $code));

        return $code === '' ? null : $code;
    }

    private function codeTaken(int $organisationId, ?string $code, ?int $ignoreId = null): bool
    {
        if ($code === null) {
            return false;
        }

        return Subject::query()
            ->where('organisation_id', $organisationId)
            ->where('code', $code)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }

    private function fail(Request $request, string $message): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message], 422)
            : back()->withErrors(['subject' => $message])->withInput();
    }
}
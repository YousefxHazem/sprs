<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Alert;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Intervention;
use App\Models\InterventionNote;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Advisor cases (interventions) and instructor referrals. */
class CaseController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $status = $request->query('status', 'active');
        $cases = Intervention::query()
            ->when(! $user->hasRole(Role::Admin), fn ($q) => $q->whereHas('student', fn ($s) => $s->where('advisor_id', $user->id)))
            ->when($status === 'active', fn ($q) => $q->where('status', '!=', 'closed'))
            ->when($status === 'closed', fn ($q) => $q->where('status', 'closed'))
            ->with(['student.user', 'course', 'creator'])
            ->orderByRaw("status = 'closed'")->orderByRaw('follow_up_on is null')->orderBy('follow_up_on')->latest()
            ->paginate(25)->withQueryString();

        return view('cases.index', compact('cases', 'status'));
    }

    /** Instructor refers a student to their advisor. */
    public function refer(Request $request, Student $student)
    {
        Gate::authorize('view-student', $student);
        $data = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'notes' => ['required', 'string', 'max:2000'],
        ], [], ['notes' => 'reason for the referral']);
        $course = Course::findOrFail($data['course_id']);
        abort_unless($request->user()->hasRole(Role::Admin) || $course->instructor_id === $request->user()->id, 403);

        $case = Intervention::create([
            'student_id' => $student->id, 'course_id' => $course->id, 'created_by' => $request->user()->id,
            'advisor_id' => $student->advisor_id, 'type' => 'referral', 'status' => 'open', 'notes' => $data['notes'],
        ]);
        if ($student->advisor_id) {
            Alert::create(['user_id' => $student->advisor_id, 'type' => 'referral',
                'message' => "{$request->user()->name} referred {$student->user->name} ({$course->code}) to you."]);
        }
        AuditLog::record('case.referred', $case, ['course' => $course->code]);

        return back()->with('status', "Referral sent to {$student->advisor?->name}.");
    }

    public function store(Request $request, Student $student)
    {
        Gate::authorize('view-student', $student);
        $data = $this->validated($request, true);
        $case = Intervention::create($data + [
            'student_id' => $student->id, 'created_by' => $request->user()->id, 'advisor_id' => $student->advisor_id,
            'closed_at' => ($data['status'] ?? null) === 'closed' ? now() : null,
        ]);
        AuditLog::record('case.created', $case, ['type' => $case->type]);

        return redirect()->route('cases.show', $case)->with('status', 'Case opened.');
    }

    public function show(Intervention $case)
    {
        Gate::authorize('manage-case', $case);
        $case->load(['student.user', 'course', 'creator', 'notesLog.user']);

        return view('cases.show', ['case' => $case]);
    }

    public function update(Request $request, Intervention $case)
    {
        Gate::authorize('manage-case', $case);
        $data = $this->validated($request, false);
        $before = $case->only(['status', 'outcome', 'follow_up_on']);
        $case->fill($data);
        $case->closed_at = $case->status === 'closed' ? ($case->closed_at ?? now()) : null;
        $case->save();
        AuditLog::record('case.updated', $case, ['before' => $before, 'after' => $case->only(['status', 'outcome', 'follow_up_on'])]);

        return back()->with('status', 'Case updated.');
    }

    public function addNote(Request $request, Intervention $case)
    {
        Gate::authorize('manage-case', $case);
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']], [], ['body' => 'note']);
        InterventionNote::create(['intervention_id' => $case->id, 'user_id' => $request->user()->id, 'body' => $data['body']]);
        AuditLog::record('case.note_added', $case);

        return back()->with('status', 'Note added.');
    }

    private function validated(Request $request, bool $creating): array
    {
        return $request->validate([
            'type' => [$creating ? 'required' : 'sometimes', Rule::in(array_keys(Intervention::TYPES))],
            'course_id' => ['nullable', 'exists:courses,id'],
            'notes' => [$creating ? 'required' : 'sometimes', 'string', 'max:3000'],
            'status' => ['sometimes', Rule::in(array_keys(Intervention::STATUSES))],
            'follow_up_on' => ['nullable', 'date'],
            'outcome' => ['nullable', 'required_if:status,closed', Rule::in(array_keys(Intervention::OUTCOMES))],
        ], ['outcome.required_if' => 'Choose an outcome before closing the case.']);
    }
}

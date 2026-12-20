<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Intervention;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StudentController extends Controller
{
    public function show(Request $request, Student $student)
    {
        Gate::authorize('view-student', $student);
        $user = $request->user();
        if ($user->hasRole(Role::Student)) {
            return redirect()->route('student.dashboard');
        }

        $student->load(['user', 'advisor']);
        $enrollments = $student->enrollments()
            ->when($user->hasRole(Role::Instructor), fn ($q) => $q->whereHas('course', fn ($c) => $c->where('instructor_id', $user->id)))
            ->with(['course.assessments', 'course.instructor', 'activities', 'results', 'currentPrediction',
                'predictions', 'recommendations' => fn ($q) => $q->orderByRaw("status = 'open' desc")->orderBy('priority')->latest('id')])
            ->get();

        $cases = $user->hasRole(Role::Instructor)
            ? collect()
            : $student->interventions()->with(['course', 'creator', 'notesLog.user'])->latest()->get();

        // Class context for the week strips: the median weekly clicks in each course.
        $medians = [];
        foreach ($enrollments as $e) {
            $medians[$e->course_id] = $e->course->medianWeeklyClicks();
        }

        AuditLog::record('student.viewed', $student);

        return view('students.show', [
            'student' => $student, 'enrollments' => $enrollments, 'cases' => $cases, 'medians' => $medians,
            'types' => Intervention::TYPES,
        ]);
    }
}

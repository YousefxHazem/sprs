<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\User;
use App\Services\PredictionRunner;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CourseAdminController extends Controller
{
    public function index()
    {
        $courses = Course::with(['instructor', 'runs' => fn ($q) => $q->latest()->limit(1)])->withCount('enrollments')->orderBy('code')->get();
        $instructors = User::where('role', 'instructor')->where('is_active', true)->orderBy('name')->get();

        return view('admin.courses', compact('courses', 'instructors'));
    }

    public function update(Request $request, Course $course)
    {
        $data = $request->validate([
            'instructor_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'instructor')],
            'current_week' => ['required', 'integer', 'min:1', 'max:'.$course->total_weeks],
        ]);
        $before = $course->only(['instructor_id', 'current_week']);
        $course->update($data);
        AuditLog::record('course.updated', $course, ['before' => $before, 'after' => $data]);

        return back()->with('status', "{$course->code} saved. Run predictions to update risk levels for week {$course->current_week}.");
    }

    public function predictAll(Request $request, PredictionRunner $runner)
    {
        $ok = 0;
        $errors = [];
        foreach (Course::orderBy('code')->get() as $course) {
            $run = $runner->run($course, $request->user());
            $run->status === 'ok' ? $ok++ : $errors[] = "{$course->code}: {$run->message}";
        }

        return back()->with($errors ? 'error' : 'status', $errors
            ? 'Some courses were not updated. '.implode(' ', $errors)
            : "Predictions updated for all {$ok} courses.");
    }
}

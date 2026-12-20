<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Course;
use App\Services\PredictionClient;
use App\Services\PredictionRunner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $courses = Course::query()
            ->when(! $user->hasRole(Role::Admin), fn ($q) => $q->where('instructor_id', $user->id))
            ->with(['instructor', 'enrollments' => fn ($q) => $q->where('status', 'active')->with('currentPrediction'),
                'runs' => fn ($q) => $q->latest()->limit(1)])
            ->orderBy('code')->get();

        return view('courses.index', compact('courses'));
    }

    public function show(Request $request, Course $course, PredictionClient $client)
    {
        Gate::authorize('view-course', $course);
        $level = $request->query('risk');
        $sort = $request->query('sort', 'risk');

        $enrollments = $course->enrollments()->where('status', 'active')
            ->with(['student.user', 'activities', 'results', 'currentPrediction', 'openRecommendations'])
            ->get();
        $course->load('assessments');
        $enrollments->each->setRelation('course', $course);

        $counts = $enrollments->groupBy(fn ($e) => $e->currentPrediction?->risk_level ?? 'none')->map->count();
        $rows = $enrollments
            ->when($level, fn ($c) => $c->filter(fn ($e) => $e->currentPrediction?->risk_level === $level))
            ->sortBy(match ($sort) {
                'name' => fn ($e) => $e->student->user->name,
                'attendance' => fn ($e) => $e->currentPrediction?->features['attendance_rate'] ?? 1,
                'score' => fn ($e) => $e->currentPrediction?->features['avg_score'] ?? 100,
                default => fn ($e) => -($e->currentPrediction?->probability ?? -1),
            })->values();

        $lastRun = $course->runs()->latest()->first();
        $lastOk = $course->runs()->where('status', 'ok')->latest()->first();
        $serviceUp = $client->health() !== null;

        $median = $course->medianWeeklyClicks();

        return view('courses.show', compact('course', 'rows', 'counts', 'level', 'sort', 'lastRun', 'lastOk', 'serviceUp', 'median'));
    }

    public function predict(Request $request, Course $course, PredictionRunner $runner)
    {
        Gate::authorize('view-course', $course);
        $run = $runner->run($course, $request->user());

        return back()->with($run->status === 'ok' ? 'status' : 'error', $run->status === 'ok'
            ? "Predictions updated for {$run->students} students in {$course->code}."
            : "Predictions were not updated. {$run->message} The previous results are still shown.");
    }
}

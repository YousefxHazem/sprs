<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Intervention;
use App\Models\PredictionRun;
use App\Models\Recommendation;
use App\Models\User;
use App\Services\PredictionClient;

class OverviewController extends Controller
{
    public function index(PredictionClient $client)
    {
        $courses = Course::with(['instructor', 'enrollments' => fn ($q) => $q->where('status', 'active')->with('currentPrediction')])
            ->orderBy('code')->get();

        $byCourse = $courses->map(function ($c) {
            $g = $c->enrollments->groupBy(fn ($e) => $e->currentPrediction?->risk_level ?? 'none')->map->count();

            return ['course' => $c, 'low' => $g['low'] ?? 0, 'medium' => $g['medium'] ?? 0, 'high' => $g['high'] ?? 0,
                'none' => $g['none'] ?? 0, 'total' => $c->enrollments->count()];
        });

        $totals = [
            'students' => Enrollment::where('status', 'active')->distinct('student_id')->count('student_id'),
            'enrollments' => Enrollment::where('status', 'active')->count(),
            'high' => $byCourse->sum('high'),
            'medium' => $byCourse->sum('medium'),
            'users' => User::where('is_active', true)->count(),
        ];

        $recs = Recommendation::selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');
        $overdue = Recommendation::where('status', 'open')->whereDate('due_on', '<', today())->count();
        $cases = Intervention::selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');
        $outcomes = Intervention::whereNotNull('outcome')->selectRaw('outcome, count(*) n')->groupBy('outcome')->pluck('n', 'outcome');
        $runs = PredictionRun::with('course', 'user')->latest()->limit(6)->get();
        $health = $client->health();

        return view('admin.overview', compact('byCourse', 'totals', 'recs', 'overdue', 'cases', 'outcomes', 'runs', 'health'));
    }
}

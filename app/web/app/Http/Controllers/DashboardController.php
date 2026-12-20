<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Alert;
use App\Models\Enrollment;
use App\Models\Intervention;
use App\Models\Recommendation;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function home(Request $request)
    {
        return redirect()->route(match ($request->user()->role) {
            Role::Student => 'student.dashboard',
            Role::Instructor => 'courses.index',
            Role::Advisor => 'advisor.dashboard',
            Role::Admin => 'admin.overview',
        });
    }

    /** A student's own view: each course, how it is going, why, and what to do. */
    public function student(Request $request)
    {
        $student = $request->user()->student()->with('advisor')->firstOrFail();
        $enrollments = $student->enrollments()->with(['course.assessments', 'course.instructor', 'activities', 'results',
            'currentPrediction', 'openRecommendations'])->get();
        $alerts = Alert::where('user_id', $request->user()->id)->latest()->limit(5)->get();
        $nextMeeting = $student->interventions()->whereNotNull('follow_up_on')->where('status', '!=', 'closed')
            ->orderBy('follow_up_on')->first();

        return view('student.dashboard', compact('student', 'enrollments', 'alerts', 'nextMeeting'));
    }

    /** Advisor caseload: who needs attention this week, ordered by risk. */
    public function advisor(Request $request)
    {
        $user = $request->user();
        $scope = fn ($q) => $user->hasRole(Role::Admin) ? $q : $q->where('advisor_id', $user->id);

        $enrollments = Enrollment::where('status', 'active')
            ->whereHas('student', $scope)
            ->with(['student.user', 'course.assessments', 'currentPrediction', 'activities', 'results', 'openRecommendations'])
            ->get();

        $atRisk = $enrollments->filter(fn ($e) => in_array($e->currentPrediction?->risk_level, ['high', 'medium'], true))
            ->sortByDesc(fn ($e) => $e->currentPrediction->probability)->values();
        $riskFilter = in_array($request->query('risk'), ['high', 'medium'], true) ? $request->query('risk') : null;
        $listed = $riskFilter ? $atRisk->filter(fn ($e) => $e->currentPrediction->risk_level === $riskFilter)->values() : $atRisk;
        $showAll = $request->boolean('all');
        $shown = $showAll ? $listed : $listed->take(10);

        $myActions = Recommendation::where('status', 'open')->where('owner_role', 'advisor')
            ->whereHas('enrollment.student', $scope)
            ->with(['enrollment.student.user', 'enrollment.course'])
            ->orderBy('due_on')->orderBy('priority')->get();

        $followUps = Intervention::whereHas('student', $scope)->where('status', '!=', 'closed')
            ->with(['student.user', 'course'])->orderByRaw('follow_up_on is null')->orderBy('follow_up_on')->limit(8)->get();

        $referrals = Intervention::whereHas('student', $scope)->where('type', 'referral')->where('status', 'open')->count();
        $students = $enrollments->pluck('student_id')->unique()->count();
        $counts = $enrollments->groupBy(fn ($e) => $e->currentPrediction?->risk_level ?? 'none')->map->count();

        return view('advisor.dashboard', compact('atRisk', 'listed', 'shown', 'riskFilter', 'showAll', 'myActions', 'followUps', 'referrals', 'students', 'counts'));
    }
}

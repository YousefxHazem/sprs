<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\Alert;
use App\Models\Course;
use App\Models\Intervention;
use App\Models\Recommendation;
use App\Models\Student;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Paginator::defaultView('partials.pagination');
        Paginator::defaultSimpleView('partials.pagination');

        // Sign-in limits: 8 attempts a minute for one account from one address, so a whole
        // computer lab behind one network address is not locked out by other people signing in.
        // A looser limit per address still stops someone trying many accounts.
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(8)->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(60)->by('ip|'.$request->ip()),
        ]);

        // Who may open a student's page.
        Gate::define('view-student', function (User $user, Student $student) {
            return match ($user->role) {
                Role::Admin => true,
                Role::Student => $student->user_id === $user->id,
                Role::Advisor => $student->advisor_id === $user->id,
                Role::Instructor => $student->enrollments()->whereHas('course', fn ($q) => $q->where('instructor_id', $user->id))->exists(),
            };
        });

        Gate::define('view-course', fn (User $user, Course $course) => $user->hasRole(Role::Admin) || $course->instructor_id === $user->id);

        // Staff may act on a recommendation when it belongs to their role and their student or course.
        Gate::define('act-on-recommendation', function (User $user, Recommendation $rec) {
            $enr = $rec->enrollment;
            return match ($user->role) {
                Role::Admin => true,
                Role::Advisor => $enr->student->advisor_id === $user->id,
                Role::Instructor => $enr->course->instructor_id === $user->id && $rec->owner_role === 'instructor',
                default => false,
            };
        });

        Gate::define('manage-case', fn (User $user, Intervention $case) => $user->hasRole(Role::Admin)
            || ($user->hasRole(Role::Advisor) && $case->student->advisor_id === $user->id));

        View::composer('components.layouts.app', function ($view) {
            $user = auth()->user();
            $view->with('unreadAlerts', $user ? Alert::where('user_id', $user->id)->whereNull('read_at')->count() : 0);
        });
    }
}

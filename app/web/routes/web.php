<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CaseController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'home'])->name('home');

    // Student
    Route::get('/my-progress', [DashboardController::class, 'student'])->middleware('role:student')->name('student.dashboard');

    // Any role, checked per student by the view-student gate
    Route::get('/students/{student}', [StudentController::class, 'show'])->name('students.show');

    // Instructor (and admin)
    Route::middleware('role:instructor,admin')->group(function () {
        Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
        Route::get('/courses/{course}', [CourseController::class, 'show'])->name('courses.show');
        Route::post('/courses/{course}/predict', [CourseController::class, 'predict'])->name('courses.predict');
        Route::post('/students/{student}/refer', [CaseController::class, 'refer'])->name('students.refer');
    });

    // Advisor (and admin)
    Route::middleware('role:advisor,admin')->group(function () {
        Route::get('/caseload', [DashboardController::class, 'advisor'])->name('advisor.dashboard');
        Route::get('/cases', [CaseController::class, 'index'])->name('cases.index');
        Route::post('/students/{student}/cases', [CaseController::class, 'store'])->name('cases.store');
        Route::get('/cases/{case}', [CaseController::class, 'show'])->name('cases.show');
        Route::patch('/cases/{case}', [CaseController::class, 'update'])->name('cases.update');
        Route::post('/cases/{case}/notes', [CaseController::class, 'addNote'])->name('cases.notes');
    });

    // Staff
    Route::patch('/recommendations/{recommendation}', [RecommendationController::class, 'update'])
        ->middleware('role:instructor,advisor,admin')->name('recommendations.update');

    Route::get('/alerts', [AlertController::class, 'index'])->name('alerts.index');
    Route::post('/alerts/read', [AlertController::class, 'readAll'])->name('alerts.read');

    // Administrator
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [Admin\OverviewController::class, 'index'])->name('overview');
        Route::resource('users', Admin\UserController::class)->except(['show', 'destroy']);
        Route::get('/courses', [Admin\CourseAdminController::class, 'index'])->name('courses.index');
        Route::patch('/courses/{course}', [Admin\CourseAdminController::class, 'update'])->name('courses.update');
        Route::post('/predict', [Admin\CourseAdminController::class, 'predictAll'])->name('predict');
        Route::get('/import', [Admin\ImportController::class, 'show'])->name('import');
        Route::post('/import', [Admin\ImportController::class, 'store'])->name('import.store');
        Route::get('/import/template/{type}', [Admin\ImportController::class, 'template'])->name('import.template');
        Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports');
        Route::get('/reports/export.csv', [Admin\ReportController::class, 'csv'])->name('reports.csv');
        Route::get('/reports/export.pdf', [Admin\ReportController::class, 'pdf'])->name('reports.pdf');
        Route::get('/audit', [Admin\AuditController::class, 'index'])->name('audit');
        Route::get('/model', [Admin\ModelController::class, 'index'])->name('model');
        Route::get('/model/chart/{name}', [Admin\ModelController::class, 'chart'])->name('model.chart');
    });
});

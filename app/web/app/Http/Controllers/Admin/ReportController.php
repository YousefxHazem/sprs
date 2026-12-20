<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Intervention;
use App\Models\Recommendation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

class ReportController extends Controller
{
    public function index()
    {
        return view('admin.reports', $this->data());
    }

    public function csv()
    {
        $d = $this->data();
        AuditLog::record('report.exported', null, ['format' => 'csv']);
        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['Course', 'Title', 'Instructor', 'Week', 'Students', 'Low', 'Medium', 'High', 'High %',
            'Open actions', 'Done actions', 'Overdue actions'], escape: '');
        foreach ($d['courses'] as $r) {
            fputcsv($out, [$r['code'], $r['title'], $r['instructor'], $r['week'], $r['total'], $r['low'], $r['medium'],
                $r['high'], $r['high_pct'], $r['open'], $r['done'], $r['overdue']], escape: '');
        }
        fputcsv($out, [], escape: '');
        fputcsv($out, ['Program', 'Students', 'Enrollments', 'High', 'High %'], escape: '');
        foreach ($d['programs'] as $p) {
            fputcsv($out, [$p['program'], $p['students'], $p['enrollments'], $p['high'], $p['high_pct']], escape: '');
        }
        rewind($out);

        return response(stream_get_contents($out), 200, ['Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="risk-report-'.now()->format('Y-m-d').'.csv"']);
    }

    public function pdf()
    {
        AuditLog::record('report.exported', null, ['format' => 'pdf']);

        return Pdf::loadView('admin.reports-pdf', $this->data())->setPaper('a4')
            ->download('risk-report-'.now()->format('Y-m-d').'.pdf');
    }

    private function data(): array
    {
        $enr = Enrollment::where('status', 'active')->with(['currentPrediction', 'student', 'course.instructor'])->get();
        $recs = Recommendation::with('enrollment')->get()->groupBy(fn ($r) => $r->enrollment->course_id);

        $courses = Course::orderBy('code')->get()->map(function ($c) use ($enr, $recs) {
            $mine = $enr->where('course_id', $c->id);
            $lv = $mine->groupBy(fn ($e) => $e->currentPrediction?->risk_level ?? 'none')->map->count();
            $r = $recs->get($c->id, collect());

            return ['code' => $c->code, 'title' => $c->title, 'instructor' => $c->instructor?->name ?? 'Not assigned',
                'week' => $c->current_week, 'total' => $mine->count(), 'low' => $lv['low'] ?? 0, 'medium' => $lv['medium'] ?? 0,
                'high' => $lv['high'] ?? 0, 'high_pct' => $this->pct($lv['high'] ?? 0, $mine->count()),
                'open' => $r->where('status', 'open')->count(), 'done' => $r->where('status', 'done')->count(),
                'overdue' => $r->filter->isOverdue()->count()];
        });

        $programs = $enr->groupBy(fn ($e) => $e->student->program)->map(fn (Collection $g, $p) => [
            'program' => $p, 'students' => $g->pluck('student_id')->unique()->count(), 'enrollments' => $g->count(),
            'high' => $g->filter(fn ($e) => $e->currentPrediction?->risk_level === 'high')->count(),
            'high_pct' => $this->pct($g->filter(fn ($e) => $e->currentPrediction?->risk_level === 'high')->count(), $g->count()),
        ])->sortBy('program')->values();

        $rules = Recommendation::selectRaw("rule_code, title, count(*) total, sum(status = 'done') done")
            ->groupBy('rule_code', 'title')->get()->sortBy(fn ($r) => (int) substr($r->rule_code, 1))->values();
        $outcomes = Intervention::whereNotNull('outcome')->selectRaw('outcome, count(*) n')->groupBy('outcome')->pluck('n', 'outcome');

        return compact('courses', 'programs', 'rules', 'outcomes') + ['generated' => now()];
    }

    private function pct(int $a, int $b): string
    {
        return $b ? number_format(100 * $a / $b, 0).'%' : '0%';
    }
}

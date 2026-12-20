<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\WeeklyActivity;
use App\Services\PredictionRunner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * CSV import of weekly attendance and LMS activity, and of assessment results.
 * The whole file is checked first. If any row has a problem, nothing is imported
 * and every problem is listed with its row number.
 */
class ImportController extends Controller
{
    private const TYPES = [
        'activity' => ['label' => 'Weekly attendance and LMS activity',
            'columns' => ['student_code', 'course_code', 'week', 'lms_clicks', 'sessions_attended', 'sessions_held'],
            'example' => ['20233197544', 'CSC 213', '10', '84', '2', '2']],
        'results' => ['label' => 'Assessment results',
            'columns' => ['student_code', 'course_code', 'assessment', 'submitted_week', 'score'],
            'example' => ['20233197544', 'CSC 213', 'Assignment 3', '11', '72']],
    ];

    public function show()
    {
        return view('admin.import', ['types' => self::TYPES]);
    }

    public function template(string $type)
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        $t = self::TYPES[$type];
        $csv = implode(',', $t['columns'])."\n".implode(',', array_map(fn ($v) => str_contains($v, ' ') ? "\"{$v}\"" : $v, $t['example']))."\n";

        return response($csv, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => "attachment; filename=\"{$type}-template.csv\""]);
    }

    public function store(Request $request, PredictionRunner $runner)
    {
        $request->validate([
            'type' => ['required', 'in:'.implode(',', array_keys(self::TYPES))],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);
        $type = $request->input('type');
        $rows = $this->readCsv($request->file('file')->getRealPath(), self::TYPES[$type]['columns'], $headerError);
        if ($headerError) {
            return back()->withErrors(['file' => $headerError]);
        }
        if (! $rows) {
            return back()->withErrors(['file' => 'The file has a header row but no data.']);
        }

        // Look-ups for the whole file.
        $enrollments = Enrollment::with(['student:id,student_code', 'course:id,code'])->get()
            ->keyBy(fn ($e) => $e->student->student_code.'|'.$e->course->code);
        $courses = Course::all()->keyBy('code');
        $assessments = Assessment::all()->groupBy('course_id')->map(fn ($g) => $g->keyBy('title'));

        $errors = [];
        $clean = [];
        foreach ($rows as $i => $r) {
            $line = $i + 2;
            $enr = $enrollments->get(trim($r['student_code']).'|'.trim($r['course_code']));
            if (! $courses->has(trim($r['course_code']))) {
                $errors[] = "Row {$line}: course \"{$r['course_code']}\" does not exist.";
                continue;
            }
            if (! $enr) {
                $errors[] = "Row {$line}: student {$r['student_code']} is not enrolled in {$r['course_code']}.";
                continue;
            }
            $course = $courses[trim($r['course_code'])];
            if ($type === 'activity') {
                $week = filter_var($r['week'], FILTER_VALIDATE_INT);
                $clicks = filter_var($r['lms_clicks'], FILTER_VALIDATE_INT);
                $att = filter_var($r['sessions_attended'], FILTER_VALIDATE_INT);
                $held = filter_var($r['sessions_held'], FILTER_VALIDATE_INT);
                if ($week === false || $week < 1 || $week > $course->total_weeks) {
                    $errors[] = "Row {$line}: week must be a whole number from 1 to {$course->total_weeks}.";
                } elseif ($clicks === false || $clicks < 0) {
                    $errors[] = "Row {$line}: lms_clicks must be a whole number, 0 or more.";
                } elseif ($held === false || $held < 0 || $att === false || $att < 0 || $att > $held) {
                    $errors[] = "Row {$line}: sessions_attended must be between 0 and sessions_held.";
                } else {
                    $clean[] = ['enrollment_id' => $enr->id, 'week' => $week, 'lms_clicks' => $clicks,
                        'sessions_attended' => $att, 'sessions_held' => $held];
                }
            } else {
                $a = $assessments->get($course->id)?->get(trim($r['assessment']));
                $week = filter_var($r['submitted_week'], FILTER_VALIDATE_INT);
                $score = filter_var($r['score'], FILTER_VALIDATE_FLOAT);
                if (! $a) {
                    $errors[] = "Row {$line}: {$r['course_code']} has no assessment called \"{$r['assessment']}\".";
                } elseif ($week === false || $week < 1 || $week > $course->total_weeks) {
                    $errors[] = "Row {$line}: submitted_week must be a whole number from 1 to {$course->total_weeks}.";
                } elseif ($score === false || $score < 0 || $score > 100) {
                    $errors[] = "Row {$line}: score must be a number from 0 to 100.";
                } else {
                    $clean[] = ['assessment_id' => $a->id, 'enrollment_id' => $enr->id, 'submitted_week' => $week, 'score' => $score];
                }
            }
            if (count($errors) >= 50) {
                $errors[] = 'Stopped after 50 problems. Fix these and upload the file again.';
                break;
            }
        }

        if ($errors) {
            return back()->withErrors(['file' => 'Nothing was imported. Fix the rows below and upload the file again.'])
                ->with('importErrors', $errors);
        }

        DB::transaction(function () use ($type, $clean) {
            foreach ($clean as $row) {
                $type === 'activity'
                    ? WeeklyActivity::updateOrCreate(['enrollment_id' => $row['enrollment_id'], 'week' => $row['week']], $row)
                    : AssessmentResult::updateOrCreate(['assessment_id' => $row['assessment_id'], 'enrollment_id' => $row['enrollment_id']], $row);
            }
        });
        AuditLog::record('import.'.$type, null, ['rows' => count($clean), 'file' => $request->file('file')->getClientOriginalName()]);

        $msg = 'Imported '.count($clean).' rows ('.self::TYPES[$type]['label'].').';
        if ($request->boolean('predict')) {
            $ok = 0;
            foreach (Course::all() as $course) {
                $ok += $runner->run($course, $request->user())->status === 'ok' ? 1 : 0;
            }
            $msg .= " Predictions updated for {$ok} courses.";
        }

        return redirect()->route('admin.import')->with('status', $msg);
    }

    /** @return array<int, array<string, string>>|null */
    private function readCsv(string $path, array $columns, ?string &$error): ?array
    {
        $error = null;
        $fh = fopen($path, 'r');
        $header = fgetcsv($fh, escape: '');
        if (! $header) {
            $error = 'The file is empty.';

            return null;
        }
        $header = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', $h))), $header);
        $missing = array_diff($columns, $header);
        if ($missing) {
            $error = 'The file is missing these columns: '.implode(', ', $missing).'. Download the template to see the expected format.';

            return null;
        }
        $rows = [];
        while (($r = fgetcsv($fh, escape: '')) !== false) {
            if (count(array_filter($r, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $rows[] = array_combine($header, array_pad(array_slice($r, 0, count($header)), count($header), ''));
        }
        fclose($fh);

        return $rows;
    }
}

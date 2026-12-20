<?php

namespace Database\Seeders;

use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use App\Models\WeeklyActivity;
use App\Models\Intervention;
use App\Models\InterventionNote;
use App\Models\Recommendation;
use App\Services\PredictionClient;
use App\Services\PredictionRunner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo data: real student records from OULAD presentation 2014J (renamed courses,
 * made-up names), at the end of week 9. Built by ml/build_demo_data.py.
 * Every demo account uses the password "password".
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('data/demo.json')), true);
        $pw = Hash::make('password');
        $mk = fn ($name, $email, $role) => User::create(['name' => $name, 'email' => $email, 'password' => $pw, 'role' => $role]);

        $mk('Yousef Hazem', 'yousef@sprs.test', 'admin');
        $advisors = [
            1 => $mk('Dr. Huda Al Mansoori', 'huda.almansoori@sprs.test', 'advisor'),
            2 => $mk('Dr. Jaffar Al Aradi', 'jaffar.alaradi@sprs.test', 'advisor'),
        ];
        $instructors = [
            1 => $mk('Dr. Nabeel Al Hamar', 'nabeel.alhamar@sprs.test', 'instructor'),
            2 => $mk('Dr. Amal Al Sadah', 'amal.alsadah@sprs.test', 'instructor'),
            3 => $mk('Mr. Sami Al Tajer', 'sami.altajer@sprs.test', 'instructor'),
            4 => $mk('Dr. Rana Al Khayyat', 'rana.alkhayyat@sprs.test', 'instructor'),
        ];

        mt_srand(11);
        $students = [];
        foreach ($data['students'] as $s) {
            $u = $mk($s['name'], $s['code'].'@sprs.test', 'student');
            $students[$s['index']] = Student::create([
                'user_id' => $u->id, 'student_code' => $s['code'], 'program' => $s['program'],
                'year_of_study' => $s['year'], 'semester_credit_hours' => [12, 15, 15, 15, 18][mt_rand(0, 4)],
                'cumulative_gpa' => $s['cumulative_gpa'], 'advisor_id' => $advisors[$s['advisor']]->id,
            ]);
        }

        $courses = [];
        $assess = [];
        foreach ($data['courses'] as $c) {
            $course = Course::create([
                'code' => $c['code'], 'title' => $c['title'], 'semester' => $c['semester'], 'credits' => $c['credits'],
                'instructor_id' => $instructors[$c['instructor']]->id, 'current_week' => $c['current_week'],
                'total_weeks' => $c['total_weeks'],
            ]);
            $courses[$c['code']] = $course;
            foreach ($c['assessments'] as $a) {
                $assess[$c['code']][$a['title']] = Assessment::create([
                    'course_id' => $course->id, 'title' => $a['title'], 'type' => $a['type'],
                    'due_week' => $a['due_week'], 'weight' => $a['weight'],
                ]);
            }
        }

        foreach ($data['enrollments'] as $e) {
            $enr = Enrollment::create(['student_id' => $students[$e['student']]->id,
                'course_id' => $courses[$e['course']]->id, 'prev_attempts' => $e['prev_attempts']]);
            foreach ($e['weekly'] as $w) {
                WeeklyActivity::create($w + ['enrollment_id' => $enr->id]);
            }
            foreach ($e['results'] as $r) {
                AssessmentResult::create(['assessment_id' => $assess[$e['course']][$r['assessment']]->id,
                    'enrollment_id' => $enr->id, 'submitted_week' => $r['submitted_week'], 'score' => $r['score']]);
            }
        }
    

        if (app(PredictionClient::class)->health()) {
            static::predictAndAddCases();
            $this->command?->info('Predictions created for all courses.');
        } else {
            $this->command?->warn('Prediction service not running, so there are no predictions yet. They are created when you start the platform with the start script, or with "php artisan sprs:demo-setup".');
        }
    }

    /** Runs the first predictions and adds a few cases, so the demo looks like a platform in use. */
    public static function predictAndAddCases(): void
    {
        foreach (Course::all() as $course) {
            app(PredictionRunner::class)->run($course);
        }
        $advisors = [1 => User::where('email', 'huda.almansoori@sprs.test')->first()];
        if (! $advisors[1] || Intervention::exists()) {
            return;
        }

        // Advisor 1 has already acted on some high-risk students.
        $high = Enrollment::whereHas('currentPrediction', fn ($q) => $q->where('risk_level', 'high'))
            ->whereHas('student', fn ($q) => $q->where('advisor_id', $advisors[1]->id))
            ->with('student.user', 'course')->orderBy('id')->take(4)->get();
        $notes = [
            ['meeting', 'follow_up', 'Met in my office. Works evening shifts four days a week and has missed Monday classes. Agreed to attend the Wednesday section instead and to email the instructor about the missed assignment.', 5],
            ['tutoring', 'in_progress', 'Referred to peer tutoring for this course. Student has booked two sessions before the next assignment.', 8],
            ['attendance_check', 'open', 'Called the student. No answer, left a message asking to book a meeting this week.', 2],
        ];
        foreach ($high as $i => $e) {
            if ($i === 3) {
                // An instructor referral waiting for the advisor.
                Intervention::create(['student_id' => $e->student_id, 'course_id' => $e->course_id,
                    'created_by' => $e->course->instructor_id, 'advisor_id' => $advisors[1]->id, 'type' => 'referral',
                    'status' => 'open', 'notes' => 'Has stopped coming to labs and did not hand in the last assignment. Seemed unwell in the last class I saw them.']);
                continue;
            }
            [$type, $status, $text, $days] = $notes[$i];
            $case = Intervention::create(['student_id' => $e->student_id, 'course_id' => $e->course_id,
                'created_by' => $advisors[1]->id, 'advisor_id' => $advisors[1]->id, 'type' => $type, 'status' => $status,
                'notes' => $text, 'follow_up_on' => now()->addDays($days)->toDateString()]);
            if ($i === 0) {
                InterventionNote::create(['intervention_id' => $case->id, 'user_id' => $advisors[1]->id,
                    'body' => 'Instructor confirmed a one-week extension for Assignment 2.']);
                Recommendation::where('enrollment_id', $e->id)->where('rule_code', 'R1')
                    ->update(['status' => 'done', 'completed_by' => $advisors[1]->id, 'completed_at' => now(), 'completion_note' => 'Met on campus.']);
            }
        }

        // A closed case with an outcome, from earlier in the semester.
        $closed = Enrollment::whereHas('currentPrediction', fn ($q) => $q->where('risk_level', 'low'))
            ->whereHas('student', fn ($q) => $q->where('advisor_id', $advisors[1]->id))->orderBy('id')->first();
        if ($closed) {
            Intervention::create(['student_id' => $closed->student_id, 'course_id' => $closed->course_id,
                'created_by' => $advisors[1]->id, 'advisor_id' => $advisors[1]->id, 'type' => 'study_plan', 'status' => 'closed',
                'notes' => 'Missed the first quiz after a family event. Made a two-week catch-up plan.',
                'outcome' => 'improved', 'closed_at' => now()->subDays(10)]);
        }
    }
}

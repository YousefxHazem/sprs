<?php

namespace App\Services;

/**
 * The rules that turn a prediction into support actions.
 *
 * Each rule reads the prediction's features (see ml/features.py) and its risk level.
 * When a rule matches, the platform creates a recommendation with an owner,
 * a deadline in working days, a staff action and a tip written for the student.
 * The same table is documented in docs/recommendation-rules.md.
 */
class RecommendationRules
{
    public static function all(): array
    {
        return [
            [
                'code' => 'R1', 'priority' => 1, 'owner' => 'advisor', 'days' => 3,
                'title' => 'Advising meeting',
                'when' => 'Risk level is high',
                'test' => fn ($f, $level) => $level === 'high',
                'staff' => 'Meet the student within 3 working days. Go through the reasons shown, agree on two or three concrete steps, and record them in a case.',
                'student' => 'Book a meeting with your advisor this week. They can help you plan the rest of the semester.',
            ],
            [
                'code' => 'R2', 'priority' => 2, 'owner' => 'instructor', 'days' => 2,
                'title' => 'Re-engagement message',
                'when' => 'No LMS activity for 2 or more weeks',
                'test' => fn ($f) => $f['inactive_recent_weeks'] >= 2,
                'staff' => 'Send the student a short personal message within 2 working days. Ask whether they can access the course and whether anything is stopping them.',
                'student' => 'You have not opened the course page for a while. Log in, check the latest announcements and catch up on this week\'s material.',
            ],
            [
                'code' => 'R3', 'priority' => 2, 'owner' => 'instructor', 'days' => 5,
                'title' => 'Catch-up plan for missed work',
                'when' => '1 or more assessments missed',
                'test' => fn ($f) => $f['missed_assessments'] >= 1,
                'staff' => 'Agree a catch-up plan for the missed assessment, with a date, or explain the course policy on missed work.',
                'student' => 'You have missed an assessment. Contact your instructor to ask what you can still do and by when.',
            ],
            [
                'code' => 'R4', 'priority' => 3, 'owner' => 'advisor', 'days' => 5,
                'title' => 'Attendance check-in',
                'when' => 'Attendance below 60%, or 20 or more points below the class',
                'test' => fn ($f) => $f['attendance_rate'] < 0.6 || $f['attendance_vs_class'] <= -0.2,
                'staff' => 'Talk to the student about attendance. Find out the cause (timetable clash, work, transport, health) and agree a target for the next two weeks.',
                'student' => 'Your attendance is low. Try to attend every session for the next two weeks; missed classes are the hardest thing to make up later.',
            ],
            [
                'code' => 'R5', 'priority' => 3, 'owner' => 'advisor', 'days' => 7,
                'title' => 'Tutoring referral',
                'when' => 'Assessment average below 50%, or 15 or more points below the class',
                'test' => fn ($f) => $f['submission_rate'] > 0 && $f['avg_score'] > 0
                    && ($f['avg_score'] < 50 || $f['score_vs_class'] <= -15),
                'staff' => 'Refer the student to peer tutoring or the learning support unit for this course, and check after two weeks that they have attended.',
                'student' => 'Your marks are below where they should be. Sign up for tutoring for this course; even two sessions before the next assessment can help.',
            ],
            [
                'code' => 'R6', 'priority' => 4, 'owner' => 'instructor', 'days' => 3,
                'title' => 'Early check-in',
                'when' => 'LMS activity dropped by more than half in the last 3 weeks',
                'test' => fn ($f) => $f['engagement_trend'] < 0.5 && $f['inactive_recent_weeks'] < 2,
                'staff' => 'Have a short word with the student after class or by message. Their activity has dropped sharply, which often comes before missed work.',
                'student' => 'Your activity on the course page has dropped recently. Set aside a fixed time each week for this course.',
            ],
            [
                'code' => 'R7', 'priority' => 4, 'owner' => 'advisor', 'days' => 7,
                'title' => 'Time management session',
                'when' => '2 or more late submissions',
                'test' => fn ($f) => $f['late_submissions'] >= 2,
                'staff' => 'Offer a time management session or a study skills workshop, and help the student list upcoming deadlines for all courses.',
                'student' => 'Several of your submissions were late. Put every deadline for this semester into your calendar and start each task a week early.',
            ],
            [
                'code' => 'R8', 'priority' => 4, 'owner' => 'advisor', 'days' => 7,
                'title' => 'Repeat course support',
                'when' => 'Previous attempt at this course, and risk is medium or high',
                'test' => fn ($f, $level) => $f['prev_attempts'] >= 1 && $level !== 'low',
                'staff' => 'Review what went wrong in the previous attempt and agree what will be different this time.',
                'student' => 'You are repeating this course. Talk to your advisor about what made it hard last time, so you can change it early.',
            ],
            [
                'code' => 'R9', 'priority' => 5, 'owner' => 'advisor', 'days' => 10,
                'title' => 'Study load review',
                'when' => 'More than 15 credit hours this semester, and risk is medium or high',
                'test' => fn ($f, $level) => $f['credits'] > 120 && $level !== 'low',
                'staff' => 'Discuss whether the current study load is realistic, including the withdrawal deadline if a course should be dropped.',
                'student' => 'You are carrying a heavy load this semester. Talk to your advisor about whether it is manageable.',
            ],
            [
                'code' => 'R10', 'priority' => 6, 'owner' => 'instructor', 'days' => 7,
                'title' => 'Monitor next week',
                'when' => 'Risk is medium and no other rule matched',
                'test' => fn ($f, $level, $matched) => $level === 'medium' && $matched === 0,
                'staff' => 'No single cause stands out. Keep an eye on this student\'s work and attendance next week.',
                'student' => 'You are doing reasonably well, but keep up regular attendance and submit work on time.',
            ],
        ];
    }

    /** Rules that match one prediction, in priority order. */
    public static function match(array $features, string $level): array
    {
        $hits = [];
        foreach (static::all() as $rule) {
            if ($rule['code'] === 'R10') {
                continue;
            }
            if (($rule['test'])($features, $level, 0)) {
                $hits[] = $rule;
            }
        }
        // Low-risk students only get rules about concrete problems (missed work, inactivity).
        if ($level === 'low') {
            $hits = array_values(array_filter($hits, fn ($r) => in_array($r['code'], ['R2', 'R3'], true)));
        }
        $r10 = collect(static::all())->firstWhere('code', 'R10');
        if (($r10['test'])($features, $level, count($hits))) {
            $hits[] = $r10;
        }
        usort($hits, fn ($a, $b) => $a['priority'] <=> $b['priority']);

        return $hits;
    }
}

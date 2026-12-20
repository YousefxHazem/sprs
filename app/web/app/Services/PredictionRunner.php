<?php

namespace App\Services;

use App\Enums\Role;
use App\Mail\HighRiskAlert;
use App\Models\Alert;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Prediction;
use App\Models\PredictionRun;
use App\Models\Recommendation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Runs predictions for one course: builds the records, calls the model,
 * stores the results, creates recommendations and sends alerts.
 *
 * If the service is down, nothing is changed and the last results stay on
 * screen (graceful degradation, as in the original design).
 */
class PredictionRunner
{
    public function __construct(private PredictionClient $client) {}

    public function run(Course $course, ?User $by = null): PredictionRun
    {
        $enrollments = $course->enrollments()->where('status', 'active')
            ->with(['activities', 'results', 'student.user', 'student.advisor', 'currentPrediction', 'course.assessments'])
            ->get();

        if ($enrollments->isEmpty()) {
            return $this->log($course, $by, 'failed', 0, 'No active students in this course.');
        }

        try {
            $response = $this->client->predict($enrollments->map->toRawRecord()->values()->all());
        } catch (Throwable $e) {
            return $this->log($course, $by, 'failed', 0, $e->getMessage());
        }

        $byId = $enrollments->keyBy('id');
        $today = CarbonImmutable::today();
        $newHigh = [];

        DB::transaction(function () use ($response, $byId, $course, $today, &$newHigh) {
            foreach ($response['results'] as $res) {
                /** @var Enrollment $enr */
                $enr = $byId->get((int) $res['ref']);
                if (! $enr) {
                    continue;
                }
                $previous = $enr->currentPrediction;
                Prediction::where('enrollment_id', $enr->id)->where('is_current', true)->update(['is_current' => false]);
                $pred = Prediction::create([
                    'enrollment_id' => $enr->id,
                    'week' => $course->current_week,
                    'probability' => $res['probability'],
                    'risk_level' => $res['risk_level'],
                    'factors' => $res['factors'],
                    'features' => $res['features'],
                    'model_version' => $response['model'],
                    'is_current' => true,
                ]);

                foreach (RecommendationRules::match($res['features'], $res['risk_level']) as $rule) {
                    // Skip if the same action is still open, or was already handled this week.
                    $exists = Recommendation::where('enrollment_id', $enr->id)->where('rule_code', $rule['code'])
                        ->where(fn ($q) => $q->where('status', 'open')
                            ->orWhereHas('prediction', fn ($p) => $p->where('week', $course->current_week)))
                        ->exists();
                    if ($exists) {
                        continue;
                    }
                    Recommendation::create([
                        'enrollment_id' => $enr->id, 'prediction_id' => $pred->id, 'rule_code' => $rule['code'],
                        'title' => $rule['title'], 'staff_action' => $rule['staff'], 'student_tip' => $rule['student'],
                        'owner_role' => $rule['owner'], 'priority' => $rule['priority'],
                        'due_on' => WorkingDays::add($today, $rule['days']),
                    ]);
                }

                if ($res['risk_level'] === 'high' && $previous?->risk_level !== 'high') {
                    $newHigh[] = $enr;
                }
            }
        });

        foreach ($newHigh as $enr) {
            $this->alertHighRisk($enr, $course);
        }

        $run = $this->log($course, $by, 'ok', count($response['results']), count($newHigh).' newly high risk');
        AuditLog::record('predictions.run', $course, ['week' => $course->current_week,
            'students' => count($response['results']), 'model' => $response['model']]);

        return $run;
    }

    private function alertHighRisk(Enrollment $enr, Course $course): void
    {
        $name = $enr->student->user->name;
        $msg = "{$name} is now high risk in {$course->code}.";
        $recipients = collect([$enr->student->advisor, $course->instructor])->filter()->unique('id');
        foreach ($recipients as $user) {
            Alert::create(['user_id' => $user->id, 'enrollment_id' => $enr->id, 'type' => 'high_risk', 'message' => $msg]);
            if (config('sprs.email_alerts')) {
                try {
                    Mail::to($user->email)->send(new HighRiskAlert($enr, $user));
                } catch (Throwable $e) {
                    Log::warning('Alert email not sent: '.$e->getMessage());
                }
            }
        }
        // The student sees a gentler in-app message.
        Alert::create(['user_id' => $enr->student->user_id, 'enrollment_id' => $enr->id, 'type' => 'support',
            'message' => "Your advisor will contact you about {$course->code}. You can also book a meeting yourself."]);
    }

    private function log(Course $course, ?User $by, string $status, int $n, string $msg): PredictionRun
    {
        return PredictionRun::create(['course_id' => $course->id, 'user_id' => $by?->id, 'week' => $course->current_week,
            'status' => $status, 'students' => $n, 'message' => $msg]);
    }
}

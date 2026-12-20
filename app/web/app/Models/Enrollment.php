<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Enrollment extends Model
{
    protected $fillable = ['student_id', 'course_id', 'prev_attempts', 'status'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(WeeklyActivity::class)->orderBy('week');
    }

    public function results(): HasMany
    {
        return $this->hasMany(AssessmentResult::class);
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(Prediction::class)->latest('id');
    }

    public function currentPrediction(): HasOne
    {
        return $this->hasOne(Prediction::class)->where('is_current', true)->latestOfMany();
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }

    public function openRecommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class)->where('status', 'open')->orderBy('priority');
    }

    /** Raw record in the shape the prediction service expects (see ml/features.py). */
    public function toRawRecord(): array
    {
        $week = $this->course->current_week;
        $acts = $this->activities->keyBy('week');
        $clicks = [];
        $attendance = [];
        for ($w = 1; $w <= $week; $w++) {
            $a = $acts->get($w);
            $clicks[] = $a ? (int) $a->lms_clicks : 0;
            $attendance[] = ($a && $a->sessions_held > 0) ? round($a->sessions_attended / $a->sessions_held, 4) : 0.0;
        }
        $results = $this->results->keyBy('assessment_id');
        $items = [];
        foreach ($this->course->assessments as $as) {
            if ($as->due_week > $week) {
                continue;
            }
            $r = $results->get($as->id);
            $known = $r && $r->submitted_week <= $week;
            $items[] = [
                'due_week' => $as->due_week,
                'submitted_week' => $known ? $r->submitted_week : null,
                'score' => $known ? (float) $r->score : null,
                'weight' => (float) $as->weight,
            ];
        }

        return [
            'ref' => (string) $this->id,
            'current_week' => $week,
            'weekly_clicks' => $clicks,
            'weekly_attendance' => $attendance,
            'assessments' => $items,
            'prev_attempts' => $this->prev_attempts,
            // The model was trained on Open University credits, where 120 is a full-time year.
            // A full-time load of 15 credit hours per semester is mapped to 120.
            'credits' => (int) round($this->student->semester_credit_hours * 8),
        ];
    }
}

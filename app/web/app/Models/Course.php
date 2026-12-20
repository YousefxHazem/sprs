<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    protected $fillable = ['code', 'title', 'semester', 'credits', 'instructor_id', 'current_week', 'total_weeks'];

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class)->orderBy('due_week');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(PredictionRun::class);
    }

    /** Median weekly LMS clicks in this course, used to scale the week strips. */
    public function medianWeeklyClicks(): float
    {
        return once(function () {
            $v = WeeklyActivity::whereIn('enrollment_id', $this->enrollments()->select('id'))->orderBy('lms_clicks')->pluck('lms_clicks');
            if ($v->isEmpty()) {
                return 1.0;
            }
            $m = intdiv($v->count(), 2);

            return max(1.0, (float) ($v->count() % 2 ? $v[$m] : ($v[$m - 1] + $v[$m]) / 2));
        });
    }

    public function label(): string
    {
        return "{$this->code} {$this->title}";
    }
}

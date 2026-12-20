<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Intervention extends Model
{
    public const TYPES = [
        'referral' => 'Referral from instructor',
        'meeting' => 'Advising meeting',
        'tutoring' => 'Tutoring referral',
        'attendance_check' => 'Attendance check-in',
        'study_plan' => 'Study or catch-up plan',
        'other' => 'Other',
    ];

    public const STATUSES = [
        'open' => 'Open',
        'in_progress' => 'In progress',
        'follow_up' => 'Waiting for follow-up',
        'closed' => 'Closed',
    ];

    public const OUTCOMES = [
        'improved' => 'Improved',
        'no_change' => 'No change',
        'worse' => 'Got worse',
        'withdrew' => 'Withdrew from course',
    ];

    protected $fillable = ['student_id', 'course_id', 'created_by', 'advisor_id', 'type', 'status', 'notes',
        'follow_up_on', 'outcome', 'closed_at'];

    protected $casts = ['follow_up_on' => 'date', 'closed_at' => 'datetime'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function advisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'advisor_id');
    }

    public function notesLog(): HasMany
    {
        return $this->hasMany(InterventionNote::class)->latest();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Recommendation extends Model
{
    protected $fillable = ['enrollment_id', 'prediction_id', 'rule_code', 'title', 'staff_action', 'student_tip',
        'owner_role', 'priority', 'due_on', 'status', 'completed_by', 'completed_at', 'completion_note'];

    protected $casts = ['due_on' => 'date', 'completed_at' => 'datetime'];

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function prediction(): BelongsTo
    {
        return $this->belongsTo(Prediction::class);
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function isOverdue(): bool
    {
        return $this->status === 'open' && $this->due_on->isPast() && ! $this->due_on->isToday();
    }
}

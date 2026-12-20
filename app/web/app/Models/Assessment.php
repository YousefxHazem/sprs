<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Assessment extends Model
{
    protected $fillable = ['course_id', 'title', 'type', 'due_week', 'weight'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}

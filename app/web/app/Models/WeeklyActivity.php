<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeeklyActivity extends Model
{
    protected $fillable = ['enrollment_id', 'week', 'lms_clicks', 'sessions_attended', 'sessions_held'];
}

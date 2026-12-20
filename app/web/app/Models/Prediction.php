<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prediction extends Model
{
    protected $fillable = ['enrollment_id', 'week', 'probability', 'risk_level', 'factors', 'features', 'model_version', 'is_current'];

    protected $casts = ['factors' => 'array', 'features' => 'array', 'is_current' => 'boolean', 'probability' => 'float'];

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }

    /** Factors that push risk up, strongest first. */
    public function concerns(): array
    {
        return array_values(array_filter($this->factors, fn ($f) => $f['impact'] > 0));
    }

    /** Factors that pull risk down. */
    public function strengths(): array
    {
        return array_values(array_filter($this->factors, fn ($f) => $f['impact'] < 0));
    }

    /**
     * Before week 9 few marks exist yet, and the model is less accurate
     * (below 85% on validation data), so the result is shown as an early estimate.
     */
    public function isEarlyEstimate(): bool
    {
        return $this->week < 9;
    }
}

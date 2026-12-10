<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Série réalisée pendant une séance (historique)
#[Fillable(['exercise_id', 'set_number', 'reps_done', 'load_kg'])]
class WorkoutLogSet extends Model
{
    protected function casts(): array
    {
        return [
            'load_kg' => 'decimal:2',
        ];
    }

    public function workoutLog(): BelongsTo
    {
        return $this->belongsTo(WorkoutLog::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }
}

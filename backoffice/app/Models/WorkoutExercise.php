<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Ligne d'une séance : exercice + objectif en cours (séries, reps, charge, repos, incrément)
#[Fillable(['exercise_id', 'position', 'sets', 'reps', 'load_kg', 'rest_seconds', 'increment_type', 'increment_value'])]
class WorkoutExercise extends Model
{
    protected function casts(): array
    {
        return [
            'load_kg' => 'decimal:2',
            'increment_value' => 'decimal:2',
        ];
    }

    public function workout(): BelongsTo
    {
        return $this->belongsTo(Workout::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }
}

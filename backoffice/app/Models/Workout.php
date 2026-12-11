<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Séance d'un programme
#[Fillable(['name', 'position', 'image_path'])]
class Workout extends Model
{
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    // Lignes de la séance, dans l'ordre
    public function lines(): HasMany
    {
        return $this->hasMany(WorkoutExercise::class)->orderBy('position');
    }
}

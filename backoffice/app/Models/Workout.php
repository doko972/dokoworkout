<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Séance d'un programme
#[Fillable(['name', 'position', 'met', 'image_path'])]
class Workout extends Model
{
    // Valeur par défaut aussi avant la première lecture en base (comme la colonne)
    protected $attributes = ['met' => 5.0];

    protected function casts(): array
    {
        return ['met' => 'float'];
    }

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

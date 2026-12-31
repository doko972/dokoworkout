<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Séance d'un programme
#[Fillable(['name', 'position', 'met', 'cardio', 'image_path'])]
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

    // Lignes de la séance, dans l'ordre. chaperone : chaque ligne connaît déjà sa séance, sans nouvelle requête.
    public function lines(): HasMany
    {
        return $this->hasMany(WorkoutExercise::class)->chaperone()->orderBy('position');
    }

    // Vrai si cette ligne s'enchaîne avec une autre, en sautant celles en pause :
    // le partenaire d'un superset mis en pause ne doit pas l'enchaîner avec l'exercice d'après.
    public function chainsAfter(WorkoutExercise $line): bool
    {
        $lines = $this->lines->values();
        $i = $lines->search(fn ($other) => $other->id === $line->id);

        while ($lines[$i]->superset_with_next && $lines->get($i + 1)?->paused) {
            $i++;
        }

        return $lines[$i]->superset_with_next && $lines->has($i + 1);
    }
}

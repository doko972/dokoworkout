<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Exercice du catalogue commun
#[Fillable(['name', 'muscle_group', 'type', 'skill_id', 'image_path'])]
class Exercise extends Model
{
    // Valeurs possibles en base => libellés affichés (listes, formulaires, validation)
    public const MUSCLE_GROUPS = [
        'tirage' => 'Tirage',
        'poussee' => 'Poussée',
        'jambes' => 'Jambes',
        'abdos' => 'Abdos',
    ];

    public const TYPES = [
        'charge' => 'Charge',
        'poids_du_corps' => 'Poids du corps',
    ];

    // Taille max de l'image (Mo) : plus grande que les autres images pour les webp animés
    public const IMAGE_MAX_MB = 5;
    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    // Lignes de séance qui utilisent cet exercice
    public function workoutLines(): HasMany
    {
        return $this->hasMany(WorkoutExercise::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Skill au poids du corps (ex. Traction) et son échelle de niveaux
#[Fillable(['name', 'measure', 'image_path'])]
class Skill extends Model
{
    // Unité de l'objectif de chaque niveau => libellé affiché
    public const MEASURES = [
        'reps' => 'Répétitions',
        'seconds' => 'Secondes',
    ];
    // Niveaux, du plus facile au plus difficile
    public function levels(): HasMany
    {
        return $this->hasMany(SkillLevel::class)->orderBy('level');
    }

    // Exercices qui font progresser ce skill
    public function exercises(): HasMany
    {
        return $this->hasMany(Exercise::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Exercice du catalogue commun
#[Fillable(['name', 'muscle_group', 'type', 'skill_id'])]
class Exercise extends Model
{
    // Valeurs possibles en base => libellés affichés (listes, formulaires, validation)
    public const MUSCLE_GROUPS = [
        'tirage' => 'Tirage',
        'poussee' => 'Poussée',
        'jambes' => 'Jambes',
    ];

    public const TYPES = [
        'charge' => 'Charge',
        'poids_du_corps' => 'Poids du corps',
    ];
    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }
}

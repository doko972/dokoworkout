<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

// Ressenti et RIR (répétitions en réserve) d'un exercice pendant une séance réalisée
#[Fillable(['exercise_id', 'feeling', 'rir'])]
class WorkoutLogFeedback extends Model
{
    // Valeurs en base => libellés affichés. Les mêmes clés sont dans l'app (data/model/Feedback.kt).
    public const FEELINGS = [
        'tres_facile' => 'Très facile',
        'facile' => 'Facile',
        'confortable' => 'Confortable',
        'zone_de_travail' => 'Zone de travail',
        'difficile' => 'Difficile',
    ];

    public const MAX_RIR = 5;   // affiché « 5+ »

    // "Confortable · RIR 2" (ou une seule des deux valeurs)
    public function label(): string
    {
        return collect([
            self::FEELINGS[$this->feeling] ?? null,
            $this->rir === null ? null : 'RIR '.$this->rir.($this->rir === self::MAX_RIR ? '+' : ''),
        ])->filter()->join(' · ');
    }
}

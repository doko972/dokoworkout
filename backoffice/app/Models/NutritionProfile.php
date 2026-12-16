<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Profil nutrition d'un compte (une ligne par compte)
#[Fillable(['birth_date', 'sex', 'height_cm', 'activity_level', 'goal'])]
class NutritionProfile extends Model
{
    // Valeurs possibles (clés identiques aux enum de la migration) => libellés affichés
    public const SEXES = ['homme' => 'Homme', 'femme' => 'Femme'];
    public const ACTIVITY_LEVELS = [
        'sedentaire' => 'Sédentaire (bureau, voiture)',
        'legere' => 'Légère (debout une partie de la journée, un peu de marche)',
        'active' => 'Active (métier debout, beaucoup de marche)',
        'tres_active' => 'Très active (métier physique)',
    ];
    public const GOALS = [
        'perte' => 'Perte de gras',
        'recomposition' => 'Recomposition',
        'maintien' => 'Maintien / santé et longévité',
        'prise' => 'Prise de muscle',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'height_cm' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

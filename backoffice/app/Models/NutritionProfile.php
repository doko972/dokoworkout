<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Profil nutrition d'un compte (une ligne par compte)
#[Fillable(['birth_date', 'sex', 'height_cm', 'activity_level', 'goal'])]
class NutritionProfile extends Model
{
    // Valeurs possibles, identiques aux enum de la migration
    public const SEXES = ['homme', 'femme'];
    public const ACTIVITY_LEVELS = ['sedentaire', 'legere', 'active', 'tres_active'];
    public const GOALS = ['perte', 'recomposition', 'maintien', 'prise'];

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

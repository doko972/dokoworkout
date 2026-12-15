<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Poids et mensurations d'un compte à une date
#[Fillable(['measured_on', 'weight_kg', 'waist_cm', 'chest_cm', 'arm_cm', 'thigh_cm'])]
class BodyMeasurement extends Model
{
    // Valeurs mesurées (toutes facultatives), dans l'ordre de l'écran
    public const VALUES = ['weight_kg', 'waist_cm', 'chest_cm', 'arm_cm', 'thigh_cm'];

    protected function casts(): array
    {
        return [
            'measured_on' => 'date',
            'weight_kg' => 'float',
            'waist_cm' => 'float',
            'chest_cm' => 'float',
            'arm_cm' => 'float',
            'thigh_cm' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Ligne d'une semaine type : jour (1 à 7), repas, aliment ou recette, grammes
#[Fillable(['weekday', 'meal', 'food_id', 'quantity_g'])]
class MealPlanItem extends Model
{
    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'quantity_g' => 'float',
        ];
    }

    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }
}

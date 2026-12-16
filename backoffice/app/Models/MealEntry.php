<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Journal des repas : un aliment mangé, à une date, dans un repas, avec sa quantité en grammes
#[Fillable(['eaten_on', 'meal', 'food_id', 'quantity_g', 'client_id'])]
class MealEntry extends Model
{
    // Les 4 repas, dans l'ordre de la journée (identiques à l'enum de la migration)
    public const MEALS = ['petit_dej', 'dejeuner', 'collation', 'diner'];

    protected function casts(): array
    {
        return [
            'eaten_on' => 'date',
            'quantity_g' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }
}

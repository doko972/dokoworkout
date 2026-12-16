<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Journal des repas : un aliment, à une date, dans un repas.
// planned_g = quantité prévue (repas préparé à l'avance) ; quantity_g = quantité mangée,
// null tant qu'elle n'est pas confirmée, 0 si l'aliment prévu n'a pas été mangé.
#[Fillable(['eaten_on', 'meal', 'food_id', 'quantity_g', 'planned_g', 'client_id'])]
class MealEntry extends Model
{
    // Les 4 repas, dans l'ordre de la journée (identiques à l'enum de la migration)
    public const MEALS = ['petit_dej', 'dejeuner', 'collation', 'diner'];

    protected function casts(): array
    {
        return [
            'eaten_on' => 'date',
            'quantity_g' => 'float',
            'planned_g' => 'float',
        ];
    }

    /**
     * Valeurs de la quantité mangée (quantité x valeur pour 100 g), ou de la quantité prévue.
     * Une valeur inconnue de l'aliment, ou une quantité vide, compte pour 0 dans les totaux.
     *
     * @return array<string, float>
     */
    public function nutrients(bool $planned = false): array
    {
        $grams = ($planned ? $this->planned_g : $this->quantity_g) ?? 0;

        return collect(Food::NUTRIENTS)
            ->mapWithKeys(fn ($key) => [$key => round(($this->food->{$key} ?? 0) * $grams / 100, 1)])
            ->all();
    }

    // Prévu et pas encore confirmé (ni mangé, ni « pas mangé »)
    public function isPending(): bool
    {
        return $this->quantity_g === null;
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

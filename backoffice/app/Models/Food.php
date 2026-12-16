<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Aliment, valeurs pour 100 g : importé de CIQUAL (ciqual_code) ou créé par un compte (user_id).
// user_id n'est pas fillable : il est rempli par le contrôleur, jamais par le formulaire.
#[Fillable(['ciqual_code', 'name', 'food_group', 'kcal', 'protein_g', 'carbs_g', 'sugars_g', 'fat_g', 'fiber_g', 'salt_g', 'portion_label', 'portion_g'])]
class Food extends Model
{
    // Sans cette ligne, Laravel chercherait une table « food » (food est indénombrable en anglais)
    protected $table = 'foods';

    // Valeurs nutritionnelles pour 100 g, dans l'ordre de l'écran
    public const NUTRIENTS = ['kcal', 'protein_g', 'carbs_g', 'sugars_g', 'fat_g', 'fiber_g', 'salt_g'];

    // Food::visibleTo($user) : aliments CIQUAL + aliments perso de ce compte
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $user->id));
    }

    protected function casts(): array
    {
        return [
            'kcal' => 'float',
            'protein_g' => 'float',
            'carbs_g' => 'float',
            'sugars_g' => 'float',
            'fat_g' => 'float',
            'fiber_g' => 'float',
            'salt_g' => 'float',
            'portion_g' => 'float',
        ];
    }

    // Propriétaire d'un aliment perso (null pour un aliment CIQUAL)
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Lignes du journal qui utilisent cet aliment
    public function mealEntries(): HasMany
    {
        return $this->hasMany(MealEntry::class);
    }
}

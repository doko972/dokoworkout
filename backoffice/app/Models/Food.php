<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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

    // Valeurs d'un aliment corrigées (étiquette, CIQUAL) : les recettes qui l'utilisent sont recalculées
    protected static function booted(): void
    {
        static::updated(fn (Food $food) => $food->recipes->each->recalculate());
    }

    // Food::visibleTo($user) : aliments CIQUAL + aliments perso de ce compte
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $user->id));
    }

    // Food::pickableBy($user) : aliments simples proposés comme ingrédients (une recette n'en contient pas une autre)
    public function scopePickableBy(Builder $query, User $user): void
    {
        $query->visibleTo($user)->doesntHave('ingredients')->orderBy('name');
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

    // Ingrédients de cette recette, avec leur quantité ($food->pivot->quantity_g). Vide pour un aliment simple.
    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Food::class, 'food_ingredients', 'recipe_id', 'food_id')
            ->withPivot('quantity_g')->withTimestamps()->orderByPivot('id');
    }

    // Recettes qui utilisent cet aliment
    public function recipes(): BelongsToMany
    {
        return $this->belongsToMany(Food::class, 'food_ingredients', 'food_id', 'recipe_id');
    }

    public function isRecipe(): bool
    {
        return $this->ingredients()->exists();
    }

    // Recette : la portion est le poids total des ingrédients, les valeurs sont ramenées à 100 g.
    // Une valeur inconnue d'un ingrédient compte pour 0, comme dans le journal.
    public function recalculate(): void
    {
        $ingredients = $this->ingredients()->get();
        $grams = $ingredients->sum(fn (Food $food) => (float) $food->pivot->quantity_g);

        foreach (self::NUTRIENTS as $key) {
            $total = $ingredients->sum(fn (Food $food) => ($food->{$key} ?? 0) * $food->pivot->quantity_g / 100);
            $this->{$key} = round($total / $grams * 100, 2);
        }

        $this->portion_g = $grams;
        $this->save();
    }

    /**
     * Valeurs pour une quantité donnée. Une valeur inconnue compte pour 0.
     *
     * @return array<string, float>
     */
    public function nutrientsFor(float $grams): array
    {
        return collect(self::NUTRIENTS)
            ->mapWithKeys(fn ($key) => [$key => round(($this->{$key} ?? 0) * $grams / 100, 1)])
            ->all();
    }

    // Nom affiché dans les listes de choix du back-office : « (perso) » distingue un aliment perso
    // d'un aliment commun du même nom
    public function pickerLabel(): string
    {
        return $this->user_id ? $this->name.' (perso)' : $this->name;
    }

    // Lignes du journal qui utilisent cet aliment
    public function mealEntries(): HasMany
    {
        return $this->hasMany(MealEntry::class);
    }
}

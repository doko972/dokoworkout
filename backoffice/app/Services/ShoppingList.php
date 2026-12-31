<?php

namespace App\Services;

use App\Models\Food;
use App\Models\MealEntry;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/*
 * Liste de courses d'une semaine : les quantités prévues dans le journal, additionnées par aliment et rangées par rayon.
 * Rien n'est enregistré : un repas prévu ajouté, modifié ou supprimé change la liste.
 * Les repas déjà mangés restent comptés, pour que la liste ne bouge pas pendant la semaine.
 */
class ShoppingList
{
    // Rayon => groupes d'aliments (foods.food_group). Un aliment sans groupe, ou d'un autre groupe, va dans le dernier rayon.
    private const AISLES = [
        'Protéines' => ['viandes crues', 'viandes cuites', 'charcuteries et alternatives végétales', 'poissons crus', 'poissons cuits', 'produits à base de poissons et produits de la mer', 'mollusques et crustacés cuits', 'oeufs', 'légumineuses', 'ingrédients pour végétariens', 'compléments alimentaires'],
        'Laitages' => ['laits', 'produits laitiers frais et alternatives végétales', 'fromages et alternatives végétales', 'crèmes et spécialités à base de crème', 'beurres'],
        'Féculents' => ['pâtes, riz et céréales', 'pommes de terre et autres tubercules', 'pains et assimilés', 'farines', 'céréales de petit-déjeuner'],
        'Légumes' => ['légumes'],
        'Fruits' => ['fruits'],
        self::OTHER_AISLE => [],
    ];

    private const OTHER_AISLE = 'Épicerie et divers';

    private const NOT_BOUGHT = ['Eau du robinet'];

    /**
     * @return array{week: string, days: int, aisles: list<array{name: string, items: list<array{food_id: int, name: string, quantity: string}>}>}
     */
    public function forWeek(User $user, CarbonInterface $monday): array
    {
        $entries = $user->mealEntries()->with('food.ingredients')
            ->whereDate('eaten_on', '>=', $monday)->whereDate('eaten_on', '<=', $monday->copy()->addDays(6))
            ->where('planned_g', '>', 0)->get();

        $items = $entries->flatMap($this->purchases(...))
            ->reject(fn ($purchase) => in_array($purchase['food']->name, self::NOT_BOUGHT, true))
            ->groupBy(fn ($purchase) => $purchase['food']->id)
            ->map(fn (Collection $same) => ['food' => $same[0]['food'], 'grams' => $same->sum('grams')])
            ->sortBy(fn ($item) => Str::lower(Str::ascii($item['food']->name)))   // « Épinard » rangé à E
            ->groupBy(fn ($item) => $this->aisle($item['food']));

        return [
            'week' => $monday->toDateString(),
            'days' => $entries->unique(fn (MealEntry $entry) => $entry->eaten_on->toDateString())->count(),   // jours avec au moins un repas prévu
            'aisles' => collect(array_keys(self::AISLES))->filter(fn ($aisle) => $items->has($aisle))
                ->map(fn ($aisle) => [
                    'name' => $aisle,
                    'items' => $items[$aisle]->map(fn ($item) => [
                        'food_id' => $item['food']->id,
                        'name' => $item['food']->name,
                        'quantity' => $this->quantity($item['food'], $item['grams']),
                    ])->all(),
                ])->values()->all(),
        ];
    }

    // Ce qu'il faut acheter pour une ligne du journal : l'aliment, ou les ingrédients de la recette au prorata
    private function purchases(MealEntry $entry): Collection
    {
        $ingredients = $entry->food->ingredients;
        if ($ingredients->isEmpty()) {
            return collect([['food' => $entry->food, 'grams' => $entry->planned_g]]);
        }

        $recipeGrams = $ingredients->sum(fn (Food $food) => (float) $food->pivot->quantity_g);

        return $ingredients->toBase()->map(fn (Food $food) => [
            'food' => $food,
            'grams' => $entry->planned_g * $food->pivot->quantity_g / $recipeGrams,
        ]);
    }

    private function aisle(Food $food): string
    {
        foreach (self::AISLES as $aisle => $groups) {
            if (in_array($food->food_group, $groups, true)) {
                return $aisle;
            }
        }

        return self::OTHER_AISLE;
    }

    // "350 g", "1,25 kg", ou avec les portions entières à acheter : "300 g (6 × œuf)"
    private function quantity(Food $food, float $grams): string
    {
        $grams = round($grams, 1);
        $text = $grams >= 1000
            ? $this->number(ceil($grams / 10) / 100).' kg'
            : $this->number(ceil($grams)).' g';

        return $food->portion_label && $food->portion_g > 0
            ? $text.' ('.ceil(round($grams / $food->portion_g, 2)).' × '.$food->portion_label.')'
            : $text;
    }

    private function number(float $value): string
    {
        return str_replace('.', ',', (string) $value);
    }
}

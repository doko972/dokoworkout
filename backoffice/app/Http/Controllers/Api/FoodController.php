<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\FoodRequest;
use App\Models\Food;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

// Aliments dans l'app : recherche, favoris, récents et aliments perso
class FoodController extends Controller
{
    // GET /api/foods?q=riz cuit : tous les mots doivent être dans le nom ; favoris en tête, 30 résultats au plus
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']], [], ['q' => 'recherche']);
        $user = $request->user();

        $query = Food::visibleTo($user);
        foreach (preg_split('/\s+/', trim($validated['q'])) as $word) {
            $query->where('name', 'like', '%'.$word.'%');
        }
        $favoriteIds = $user->favoriteFoods()->pluck('foods.id');

        $foods = $query->orderBy('name')->limit(200)->get()
            ->sortBy(fn ($food) => $favoriteIds->contains($food->id) ? 0 : 1)   // tri stable : l'ordre alphabétique reste
            ->take(30);

        return $this->list($foods, $favoriteIds);
    }

    public function favorites(Request $request): JsonResponse
    {
        $foods = $request->user()->favoriteFoods()->orderBy('name')->get();

        return $this->list($foods, $foods->pluck('id'));
    }

    // 20 derniers aliments mangés, du plus récent au plus ancien, sans doublon
    public function recent(Request $request): JsonResponse
    {
        $user = $request->user();
        $foodIds = $user->mealEntries()->latest('eaten_on')->latest('id')->limit(200)->pluck('food_id')->unique()->take(20);
        $foods = Food::whereIn('id', $foodIds)->get()->sortBy(fn ($food) => $foodIds->search($food->id));

        return $this->list($foods, $user->favoriteFoods()->pluck('foods.id'));
    }

    // Aliment perso : visible par ce compte seulement
    public function store(FoodRequest $request): JsonResponse
    {
        $food = $request->user()->foods()->create($request->validated());

        return response()->json(['data' => $this->format($food, false)], 201);
    }

    // Modifier son aliment perso (valeurs, portion). Les aliments CIQUAL et ceux des autres comptes : 404.
    public function update(FoodRequest $request, Food $food): JsonResponse
    {
        abort_unless($food->user_id === $request->user()->id, 404);
        // Ses valeurs viennent de ses ingrédients
        abort_if($food->isRecipe(), 422, 'Cette recette se modifie dans le back-office.');
        $food->update($request->validated());

        return response()->json(['data' => $this->format($food, $request->user()->favoriteFoods()->where('foods.id', $food->id)->exists())]);
    }

    public function favorite(Request $request, Food $food): Response
    {
        $this->authorizeFood($request->user(), $food);
        $request->user()->favoriteFoods()->syncWithoutDetaching([$food->id]);

        return response()->noContent();
    }

    public function unfavorite(Request $request, Food $food): Response
    {
        $this->authorizeFood($request->user(), $food);
        $request->user()->favoriteFoods()->detach($food->id);

        return response()->noContent();
    }

    // L'aliment perso d'un autre compte n'existe pas pour celui-ci
    private function authorizeFood(User $user, Food $food): void
    {
        abort_unless($food->user_id === null || $food->user_id === $user->id, 404);
    }

    private function list(Collection $foods, Collection $favoriteIds): JsonResponse
    {
        return response()->json(['data' => $foods->map(fn ($food) => $this->format($food, $favoriteIds->contains($food->id)))->values()]);
    }

    private function format(Food $food, bool $isFavorite): array
    {
        return [
            'id' => $food->id,
            'name' => $food->name,
            'food_group' => $food->food_group,
            'is_custom' => $food->user_id !== null,
            'is_favorite' => $isFavorite,
        ] + $food->only([...Food::NUTRIENTS, 'portion_label', 'portion_g']);
    }
}

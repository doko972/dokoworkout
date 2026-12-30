<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecipeRequest;
use App\Models\Food;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// Recettes du compte connecté. Une recette est un aliment perso : l'app la trouve dans la recherche d'aliments.
class RecipeController extends Controller
{
    public function index(Request $request): View
    {
        return view('recipes.index', ['recipes' => $request->user()->recipes()->with('ingredients')->orderBy('name')->get()]);
    }

    public function create(Request $request): View
    {
        return view('recipes.create', $this->formData($request, new Food(['portion_label' => 'portion'])));
    }

    public function store(RecipeRequest $request): RedirectResponse
    {
        $this->save($request, $request->user()->foods()->make());

        return redirect()->route('recipes.index')->with('success', 'Recette créée.');
    }

    public function edit(Request $request, Food $recipe): View
    {
        $this->authorizeRecipe($request, $recipe);

        return view('recipes.edit', $this->formData($request, $recipe));
    }

    public function update(RecipeRequest $request, Food $recipe): RedirectResponse
    {
        $this->authorizeRecipe($request, $recipe);
        $this->save($request, $recipe);

        return redirect()->route('recipes.index')->with('success', 'Recette modifiée.');
    }

    public function destroy(Request $request, Food $recipe): RedirectResponse
    {
        $this->authorizeRecipe($request, $recipe);

        try {
            $recipe->delete();
        } catch (QueryException) {
            return back()->with('error', "« {$recipe->name} » est utilisée dans ton journal des repas ou une semaine type : suppression impossible.");
        }

        return redirect()->route('recipes.index')->with('success', 'Recette supprimée.');
    }

    // Enregistre la recette et ses ingrédients, puis calcule ses valeurs (tout ou rien)
    private function save(RecipeRequest $request, Food $recipe): void
    {
        DB::transaction(function () use ($request, $recipe) {
            $recipe->fill($request->safe()->only('name', 'portion_label'))->save();
            $recipe->ingredients()->sync($request->ingredientsToSync());
            $recipe->recalculate();
        });
    }

    // La recette d'un autre compte, ou un aliment simple, n'existe pas ici
    private function authorizeRecipe(Request $request, Food $recipe): void
    {
        abort_unless($recipe->user_id === $request->user()->id && $recipe->isRecipe(), 404);
    }

    // Variables communes aux formulaires : la recette, ses lignes et la liste des aliments proposés
    private function formData(Request $request, Food $recipe): array
    {
        $lines = $recipe->ingredients->map(fn (Food $food) => [
            'food' => $food->pickerLabel(),
            'quantity_g' => (float) $food->pivot->quantity_g,
        ])->all();

        return [
            'recipe' => $recipe,
            // Après une erreur, on reprend ce qui a été tapé ; une nouvelle recette commence avec une ligne vide
            'lines' => array_values(old('ingredients', $lines)) ?: [['food' => '', 'quantity_g' => '']],
            'foodLabels' => Food::pickableBy($request->user())->get()->map->pickerLabel(),
        ];
    }
}

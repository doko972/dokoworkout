<?php

namespace App\Http\Controllers;

use App\Http\Requests\MealPlanRequest;
use App\Models\MealPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Semaines types du compte connecté. Les menus d'un jour sont gérés par MealPlanDayController.
class MealPlanController extends Controller
{
    public function index(Request $request): View
    {
        return view('meal-plans.index', ['plans' => $request->user()->mealPlans()->withCount('items')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('meal-plans.create', ['plan' => new MealPlan()]);
    }

    // Après création, on arrive sur la semaine pour remplir ses jours
    public function store(MealPlanRequest $request): RedirectResponse
    {
        $plan = $request->user()->mealPlans()->create($request->validated());

        return redirect()->route('meal-plans.edit', $plan)->with('success', 'Semaine type créée. Remplis maintenant ses jours.');
    }

    // Page de la semaine : son nom + les menus et le total de chaque jour
    public function edit(Request $request, MealPlan $mealPlan): View
    {
        $this->authorizePlan($request, $mealPlan);
        $items = $mealPlan->items()->with('food')->get();

        // Pour chaque jour : ses lignes rangées par repas, et ses totaux
        $days = collect(MealPlan::WEEKDAYS)->map(function ($label, $weekday) use ($items) {
            $lines = $items->where('weekday', $weekday);
            $nutrients = $lines->map(fn ($item) => $item->food->nutrientsFor($item->quantity_g));

            return [
                'label' => $label,
                'meals' => $lines->groupBy('meal'),
                'totals' => collect(['kcal', 'protein_g', 'carbs_g', 'fat_g'])
                    ->mapWithKeys(fn ($key) => [$key => (int) round($nutrients->sum($key))]),
            ];
        });

        return view('meal-plans.edit', ['plan' => $mealPlan, 'days' => $days]);
    }

    public function update(MealPlanRequest $request, MealPlan $mealPlan): RedirectResponse
    {
        $this->authorizePlan($request, $mealPlan);
        $mealPlan->update($request->validated());

        return redirect()->route('meal-plans.edit', $mealPlan)->with('success', 'Semaine type modifiée.');
    }

    // Supprime aussi ses lignes (cascade). Le journal des repas n'est pas touché.
    public function destroy(Request $request, MealPlan $mealPlan): RedirectResponse
    {
        $this->authorizePlan($request, $mealPlan);
        $mealPlan->delete();

        return redirect()->route('meal-plans.index')->with('success', 'Semaine type supprimée.');
    }

    // Aussi utilisé par MealPlanDayController : la semaine d'un autre compte n'existe pas ici
    public static function authorizePlan(Request $request, MealPlan $plan): void
    {
        abort_unless($plan->user_id === $request->user()->id, 404);
    }
}

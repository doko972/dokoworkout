<?php

namespace App\Http\Controllers;

use App\Http\Requests\MealPlanDayRequest;
use App\Models\Food;
use App\Models\MealEntry;
use App\Models\MealPlan;
use App\Models\MealPlanItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// Menus d'un jour de la semaine type (URL /meal-plans/{meal_plan}/days/{weekday})
class MealPlanDayController extends Controller
{
    public function edit(Request $request, MealPlan $mealPlan, int $weekday): View
    {
        MealPlanController::authorizePlan($request, $mealPlan);

        // Lignes dans l'ordre des repas de la journée
        $lines = $mealPlan->items()->with('food')->where('weekday', $weekday)->get()
            ->sortBy(fn (MealPlanItem $item) => array_search($item->meal, MealEntry::MEALS))
            ->map(fn (MealPlanItem $item) => [
                'meal' => $item->meal,
                'food' => $item->food->pickerLabel(),
                'quantity_g' => $item->quantity_g,
            ])->values()->all();

        return view('meal-plans.day', [
            'plan' => $mealPlan,
            'weekday' => $weekday,
            // Après une erreur, on reprend ce qui a été tapé ; un jour vide commence avec une ligne
            'lines' => array_values(old('lines', $lines)) ?: [['meal' => 'petit_dej', 'food' => '', 'quantity_g' => '']],
            'foodLabels' => Food::visibleTo($request->user())->orderBy('name')->get()->map->pickerLabel(),
        ]);
    }

    // Remplace toutes les lignes de ce jour par celles du formulaire (tout ou rien)
    public function update(MealPlanDayRequest $request, MealPlan $mealPlan, int $weekday): RedirectResponse
    {
        MealPlanController::authorizePlan($request, $mealPlan);

        DB::transaction(function () use ($request, $mealPlan, $weekday) {
            $mealPlan->items()->where('weekday', $weekday)->delete();
            $mealPlan->items()->createMany($request->items($weekday));
        });

        return redirect()->route('meal-plans.edit', $mealPlan)->with('success', MealPlan::WEEKDAYS[$weekday].' enregistré.');
    }
}

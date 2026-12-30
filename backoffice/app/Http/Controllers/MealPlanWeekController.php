<?php

namespace App\Http\Controllers;

use App\Http\Requests\MealPlanWeekRequest;
use App\Models\MealPlan;
use App\Services\MealPlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// Créer une vraie semaine à partir de la semaine type : aperçu, puis repas prévus dans le journal
class MealPlanWeekController extends Controller
{
    public function show(MealPlanWeekRequest $request, MealPlan $mealPlan, MealPlanService $service): View
    {
        MealPlanController::authorizePlan($request, $mealPlan);

        return view('meal-plans.week', [
            'plan' => $mealPlan,
            'weeks' => MealPlanWeekRequest::weeks(),
            'week' => $request->validated('week'),
            'kcal' => $request->kcal(),
            'days' => $service->preview($mealPlan, $request->monday(), $request->kcal()),
        ]);
    }

    public function store(MealPlanWeekRequest $request, MealPlan $mealPlan, MealPlanService $service): RedirectResponse
    {
        MealPlanController::authorizePlan($request, $mealPlan);
        $created = $service->createWeek($request->user(), $mealPlan, $request->monday(), $request->kcal(), $request->boolean('replace'));

        return redirect()->route('meal-plans.edit', $mealPlan)->with('success', $created
            ? "Semaine créée : {$created} aliments prévus. Ils sont dans l'onglet Nutrition de l'app."
            : 'Rien à ajouter : ces repas étaient déjà prévus.');
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MealEntry;
use App\Services\NutritionCalculator;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Écran Nutrition d'un jour : objectif (avec le détail du calcul), repas, total mangé, total prévu et reste
class NutritionDayController extends Controller
{
    public function __invoke(Request $request, NutritionCalculator $calculator): JsonResponse
    {
        $validated = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = Carbon::parse($validated['date'] ?? today());
        $user = $request->user();

        // Objectif : null tant que le profil ou une pesée manque (missing dit lequel)
        $day = $calculator->forDay($user, $date);
        $missing = array_values(array_filter([
            $user->nutritionProfile ? null : 'profile',
            $user->bodyMeasurements()->whereNotNull('weight_kg')->whereDate('measured_on', '<=', $date)->exists() ? null : 'weight',
        ]));

        $entries = $user->mealEntries()->with('food')->whereDate('eaten_on', $date)->orderBy('id')->get();
        $meals = collect(MealEntry::MEALS)->mapWithKeys(fn ($meal) => [
            $meal => $entries->where('meal', $meal)->map(fn ($entry) => MealEntryController::format($entry))->values(),
        ]);

        // Mangé = quantités confirmées seulement ; prévu = quantités prévues (null si rien n'est prévu ce jour-là)
        $sum = fn ($lines, bool $planned) => collect(['kcal', 'protein_g', 'carbs_g', 'fat_g', 'fiber_g'])
            ->mapWithKeys(fn ($key) => [$key => round($lines->sum(fn ($entry) => $entry->nutrients($planned)[$key]), 1)]);
        $eaten = $sum($entries, false);
        $plannedEntries = $entries->whereNotNull('planned_g');
        $planned = $plannedEntries->isEmpty() ? null : $sum($plannedEntries, true);

        $remaining = $day ? [
            'kcal' => (int) round($day['target']['calories'] - $eaten['kcal']),
            'protein_g' => (int) round($day['target']['protein_g'] - $eaten['protein_g']),
            'carbs_g' => (int) round($day['target']['carbs_g'] - $eaten['carbs_g']),
            'fat_g' => (int) round($day['target']['fat_g'] - $eaten['fat_g']),
        ] : null;

        return response()->json(['data' => [
            'date' => $date->toDateString(),
            'missing' => $missing,
            'weight_kg' => $day['weight_kg'] ?? null,
            'age' => $day['age'] ?? null,
            'sessions' => $day['sessions'] ?? [],
            'target' => $day['target'] ?? null,
            'meals' => $meals,
            'eaten' => $eaten,
            'planned' => $planned,
            'pending' => $entries->filter(fn ($entry) => $entry->isPending())->count(),   // lignes prévues à confirmer
            'remaining' => $remaining,
            'source' => 'Anses. 2025. Table de composition nutritionnelle des aliments Ciqual',
        ]]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\MealEntryRequest;
use App\Models\MealEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

// Journal des repas : ajouter un aliment mangé ou prévu, confirmer ou corriger la quantité, changer de repas, supprimer
class MealEntryController extends Controller
{
    public function store(MealEntryRequest $request): JsonResponse
    {
        $user = $request->user();
        $clientId = $request->validated('client_id');

        // Même client_id déjà reçu (envoi rejoué) : on renvoie la ligne existante, sans doublon
        $existing = $clientId ? $user->mealEntries()->where('client_id', $clientId)->first() : null;
        if ($existing) {
            return response()->json(['data' => self::format($existing)]);
        }

        $entry = $user->mealEntries()->create($request->validated());

        return response()->json(['data' => self::format($entry)], 201);
    }

    public function update(MealEntryRequest $request, MealEntry $mealEntry): JsonResponse
    {
        $this->authorizeEntry($request, $mealEntry);
        $mealEntry->update($request->validated());

        return response()->json(['data' => self::format($mealEntry)]);
    }

    public function destroy(Request $request, MealEntry $mealEntry): Response
    {
        $this->authorizeEntry($request, $mealEntry);
        $mealEntry->delete();

        return response()->noContent();
    }

    private function authorizeEntry(Request $request, MealEntry $mealEntry): void
    {
        abort_unless($mealEntry->user_id === $request->user()->id, 403);
    }

    // Aussi utilisé par l'écran du jour (NutritionDayController)
    public static function format(MealEntry $entry): array
    {
        return [
            'id' => $entry->id,
            'eaten_on' => $entry->eaten_on->toDateString(),
            'meal' => $entry->meal,
            'quantity_g' => $entry->quantity_g,      // null = prévu, pas encore confirmé ; 0 = pas mangé
            'planned_g' => $entry->planned_g,        // null = ajouté sans prévision
            'planned_kcal' => $entry->planned_g === null ? null : $entry->nutrients(true)['kcal'],
            'food' => ['id' => $entry->food->id, 'name' => $entry->food->name],
        ] + $entry->nutrients();   // ce qui a été mangé (0 tant que la ligne n'est pas confirmée)
    }
}

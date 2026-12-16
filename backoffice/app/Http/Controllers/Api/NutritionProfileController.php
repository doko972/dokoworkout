<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\NutritionProfileRequest;
use App\Models\NutritionProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Profil nutrition du compte connecté (une seule ligne par compte)
class NutritionProfileController extends Controller
{
    // 404 tant que le profil n'est pas rempli : l'app affiche alors le formulaire
    public function show(Request $request): JsonResponse
    {
        $profile = $request->user()->nutritionProfile;
        abort_unless($profile, 404, 'Profil nutrition non rempli.');

        return response()->json(['data' => $this->format($profile)]);
    }

    // Crée le profil la première fois, le modifie ensuite
    public function update(NutritionProfileRequest $request): JsonResponse
    {
        $profile = $request->user()->nutritionProfile()->updateOrCreate([], $request->validated());

        return response()->json(['data' => $this->format($profile)], $profile->wasRecentlyCreated ? 201 : 200);
    }

    private function format(NutritionProfile $profile): array
    {
        return ['birth_date' => $profile->birth_date->toDateString()]
            + $profile->only('sex', 'height_cm', 'activity_level', 'goal');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\Api\NutritionProfileRequest;
use Illuminate\Http\RedirectResponse;

// Section « Profil nutrition » de la page Profil : mêmes champs et mêmes règles que dans l'app
class NutritionProfileController extends Controller
{
    public function update(NutritionProfileRequest $request): RedirectResponse
    {
        $request->user()->nutritionProfile()->updateOrCreate([], $request->validated());

        return redirect()->route('profile.edit')->with('status', 'nutrition-profile-updated');
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Calendrier de l'app : jours entraînés et objectif de séances par semaine.
// La série de semaines tenues est calculée par l'app, qui y ajoute les séances pas encore envoyées.
class CalendarController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(['data' => [
            // Chaque jour une seule fois, même avec deux séances ce jour-là
            'days' => $user->workoutLogs()->orderBy('performed_on')->pluck('performed_on')
                ->map(fn ($date) => $date->toDateString())->unique()->values(),
            'weekly_goal' => $user->weekly_goal,
        ]]);
    }

    public function updateGoal(Request $request): JsonResponse
    {
        $validated = $request->validate(['weekly_goal' => ['required', 'integer', 'between:1,7']], [], ['weekly_goal' => 'objectif']);

        // weekly_goal n'est pas « fillable » : on le change ici seulement
        $request->user()->forceFill($validated)->save();

        return $this->index($request);
    }
}

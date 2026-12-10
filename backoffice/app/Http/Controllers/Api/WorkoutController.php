<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\WorkoutResource;
use App\Models\Workout;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

// Séances à faire, avec l'objectif du jour de chaque exercice
class WorkoutController extends Controller
{
    // Prochaine séance du cycle ({"data": null} si le compte n'a aucun programme)
    public function next(Request $request): WorkoutResource|JsonResponse
    {
        $workout = $request->user()->nextWorkout();

        if (! $workout) {
            return response()->json(['data' => null]);
        }

        return new WorkoutResource($workout->load('lines.exercise.skill'));
    }

    public function show(Workout $workout): WorkoutResource
    {
        Gate::authorize('manage', $workout->program);   // 403 si ce n'est pas mon programme

        return new WorkoutResource($workout->load('lines.exercise.skill'));
    }
}

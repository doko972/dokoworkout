<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exercise;
use App\Services\PerformanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Courbes de progression de l'app : meilleure série de chaque séance sur un exercice
class ExerciseProgressController extends Controller
{
    public function __invoke(Request $request, Exercise $exercise, PerformanceService $performance): JsonResponse
    {
        return response()->json(['data' => [
            'exercise' => ['id' => $exercise->id, 'name' => $exercise->name, 'type' => $exercise->type],
            'measure' => $exercise->skill?->measure ?? 'reps',   // reps ou seconds (gainage...)
            'points' => $performance->progress($request->user(), $exercise->id),
        ]]);
    }
}

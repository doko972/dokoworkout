<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\WorkoutLogResource;
use App\Models\WorkoutLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

// Historique des séances du compte connecté
class WorkoutLogController extends Controller
{
    // 20 par page ; la réponse contient aussi "links" et "meta" pour charger la suite
    public function index(Request $request): AnonymousResourceCollection
    {
        $logs = $request->user()->workoutLogs()
            ->with('workout')
            ->latest('performed_on')
            ->latest('id')
            ->paginate(20);

        return WorkoutLogResource::collection($logs);
    }

    // Détail avec les séries réalisées
    public function show(Request $request, WorkoutLog $workoutLog): WorkoutLogResource
    {
        abort_unless($workoutLog->user_id === $request->user()->id, 403);

        return new WorkoutLogResource($workoutLog->load(['workout', 'sets.exercise']));
    }
}

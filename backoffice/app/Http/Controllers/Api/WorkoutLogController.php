<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\FinishWorkoutRequest;
use App\Http\Resources\WorkoutLogResource;
use App\Models\Workout;
use App\Models\WorkoutLog;
use App\Services\ProgressionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

// Historique des séances du compte connecté, et enregistrement d'une séance terminée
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

        return new WorkoutLogResource($workoutLog->load(['workout', 'sets.exercise', 'feedback']));
    }

    // Séance terminée : enregistrée dans l'historique, puis progression appliquée
    // (charges augmentées, niveaux débloqués). Renvoie le bilan à afficher.
    public function store(FinishWorkoutRequest $request, Workout $workout, ProgressionService $progression): JsonResponse
    {
        // Déjà reçue (renvoi après une coupure réseau) : on répond OK sans rien refaire
        $clientId = $request->validated('client_id');
        $existing = $clientId ? $request->user()->workoutLogs()->where('client_id', $clientId)->first() : null;
        if ($existing) {
            return response()->json([
                'log' => new WorkoutLogResource($existing->load(['workout', 'sets.exercise', 'feedback'])),
                'results' => [],
            ]);
        }

        $result = $progression->finishWorkout(
            $request->user(),
            $workout,
            $request->setsData(),
            $request->validated('duration_seconds'),
            $request->validated('performed_on'),
            $clientId,
            $request->validated('feedback') ?? [],
        );

        return response()->json([
            'log' => new WorkoutLogResource($result['log']->load(['workout', 'sets.exercise', 'feedback'])),
            'results' => $result['results'],
        ], 201);
    }
}

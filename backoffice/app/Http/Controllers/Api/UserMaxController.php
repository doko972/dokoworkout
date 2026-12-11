<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SaveMaxesRequest;
use App\Models\Exercise;
use App\Services\ProgramTemplateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Écran « Mes max » : les exercices avec charge du programme actif et le max connu de chacun
class UserMaxController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $program = $user->activeProgram();
        $maxes = $user->maxes()->pluck('one_rep_max_kg', 'exercise_id');

        $exercises = $program
            ? Exercise::where('type', 'charge')
                ->whereHas('workoutLines.workout', fn ($query) => $query->where('program_id', $program->id))
                ->orderBy('name')->get()
            : collect();

        return response()->json([
            'data' => $exercises->map(fn ($exercise) => [
                'exercise' => ['id' => $exercise->id, 'name' => $exercise->name],
                'one_rep_max_kg' => isset($maxes[$exercise->id]) ? (float) $maxes[$exercise->id] : null,
            ]),
        ]);
    }

    // Enregistre les perfs, recalcule les charges du programme actif, puis renvoie la liste à jour
    public function update(SaveMaxesRequest $request, ProgramTemplateService $service): JsonResponse
    {
        $service->saveMaxes($request->user(), $request->validated('maxes'));

        return $this->index($request);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\WorkoutLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Historique des séances du compte connecté (lecture seule : les séances
// sont enregistrées par l'app Android, via le service de progression)
class WorkoutLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = $request->user()->workoutLogs()
            ->with('workout')
            ->latest('performed_on')
            ->latest('id')
            ->paginate(20);

        // Les 20 derniers protocoles du coach tapis
        $cardioLogs = $request->user()->cardioLogs()->latest('performed_on')->latest('id')->take(20)->get();

        return view('history.index', compact('logs', 'cardioLogs'));
    }

    // Détail d'une séance : séries regroupées par exercice
    public function show(Request $request, WorkoutLog $workoutLog): View
    {
        abort_unless($workoutLog->user_id === $request->user()->id, 403);

        $workoutLog->load(['workout', 'sets.exercise', 'feedback']);
        $setsByExercise = $workoutLog->sets->groupBy('exercise_id');

        return view('history.show', [
            'log' => $workoutLog,
            'setsByExercise' => $setsByExercise,
            'feedback' => $workoutLog->feedback->keyBy('exercise_id'),
        ]);
    }
}
